<?php

declare(strict_types=1);

use App\Domains\Access\SystemRole;
use App\Domains\Assistant\Engine\AssistantEngine;
use App\Domains\Assistant\Engine\AssistantTurn;
use App\Domains\Assistant\Engine\HotelAssistantAgent;
use App\Domains\Assistant\Engine\ToolContext;
use App\Domains\Assistant\Engine\Tools\CancelMyBooking;
use App\Domains\Assistant\Engine\Tools\QuoteBookingChange;
use App\Domains\BookingRequests\BookingChangeRequest;
use App\Domains\BookingRequests\BookingChangeRequests;
use App\Domains\BookingRequests\BookingRequest;
use App\Domains\BookingRequests\BookingRequestStatus;
use App\Domains\Bookings\BookingLifecycle;
use App\Domains\Bookings\BookingStatus;
use App\Domains\Conversations\Jobs\ReplyToGuest;
use App\Domains\Conversations\Models\Conversation;
use App\Domains\Tenancy\TenantContext;
use App\Domains\WhatsApp\AccountStatus;
use App\Domains\WhatsApp\Models\WhatsAppAccount;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Laravel\Ai\Responses\Data\ToolCall;
use Laravel\Ai\Tools\Request;

require_once __DIR__.'/helpers.php';
require_once __DIR__.'/../Assistant/helpers.php';
require_once __DIR__.'/../Access/helpers.php';
require_once __DIR__.'/../Bookings/helpers.php';

/*
 * 0.40.5: Pooja's open errors of 2 December — what the guest is told about
 * cancellations and changes is always what really happened.
 */
beforeEach(function (): void {
    configureMeta();
    Mail::fake();
    Queue::fake([ReplyToGuest::class]);
    Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.OUT']]])]);
    $this->travelTo('2026-12-02 10:00:00');
    ['hotel' => $this->hotel, 'exe' => $this->exe] = assistantHotel();
    $this->in = fn (callable $callback) => app(TenantContext::class)->run($this->hotel, $callback);
    ($this->in)(fn () => WhatsAppAccount::query()->create(['waba_id' => '9000', 'phone_number_id' => '5550001', 'status' => AccountStatus::Connected, 'token' => 't']));
    webhookPost($this, [inbound('wamid.p1', from: '2250700000009', name: 'Pooja')]);
    $this->conversation = ($this->in)(fn () => Conversation::query()->with('contact.guest')->sole());
    $this->tool = fn (string $class, array $arguments): array => ($this->in)(fn () => json_decode((string) (new $class(new ToolContext('fr', $this->conversation->id)))->handle(new Request($arguments)), true));
    $this->request = function (string $in = '2027-05-27', string $out = '2027-05-29'): BookingRequest {
        HotelAssistantAgent::fake([
            new ToolCall('c'.$in, 'request_booking', ['guest_name' => 'Pooja Test', 'category_code' => 'EXE', 'check_in' => $in, 'check_out' => $out, 'adults' => 2, 'additional_room' => true]),
            aiReply('Votre demande a été transmise à la réception.', ['intent' => 'booking_request']),
        ]);
        ($this->in)(fn () => app(AssistantEngine::class)->respond([AssistantTurn::guest('Réservez')], $this->conversation->id));

        return ($this->in)(fn () => BookingRequest::query()->latest('created_at')->latest('id')->firstOrFail());
    };
});

it('never tells the guest something is cancelled unless it really was (issues 1, 5, 8, 9)', function (): void {
    ($this->request)();
    HotelAssistantAgent::fake([
        aiReply('C’est fait : votre demande est annulée.', ['intent' => 'modification_or_cancellation']),
        aiReply('C’est fait : votre demande est annulée.', ['intent' => 'modification_or_cancellation']),
    ]);

    $result = ($this->in)(fn () => app(AssistantEngine::class)->respond([AssistantTurn::guest('Oui, annulez')], $this->conversation->id));

    expect($result->handover)->toBeTrue()
        ->and($result->handoverReason)->toBe('guardrail')
        ->and(collect($result->guardrails)->firstWhere('check', 'cancellation_really_done')['passed'])->toBeFalse()
        ->and(($this->in)(fn () => BookingRequest::query()->sole()->status))->toBe(BookingRequestStatus::Pending);
});

it('lets the bot say cancelled once cancel_booking did it, and the request can no longer be approved (issue 9)', function (): void {
    $request = ($this->request)();
    ($this->tool)(CancelMyBooking::class, ['booking_reference' => $request->reference, 'confirm' => false]);
    HotelAssistantAgent::fake([
        new ToolCall('x', 'cancel_booking', ['booking_reference' => $request->reference, 'confirm' => true]),
        aiReply('C’est fait : votre demande est annulée.', ['intent' => 'modification_or_cancellation']),
    ]);

    $result = ($this->in)(fn () => app(AssistantEngine::class)->respond([AssistantTurn::guest('Oui, annulez')], $this->conversation->id));

    expect($result->reply)->toContain('annulée')
        ->and(($this->in)(fn () => $request->fresh()->status))->toBe(BookingRequestStatus::Withdrawn);

    asStaffOf($this->hotel, staffMember($this->hotel, SystemRole::Manager))
        ->post(route('hotel.booking-requests.approve', $request), ['edit' => false, 'acknowledge_price' => false]);

    expect(($this->in)(fn () => $request->fresh()->status))->toBe(BookingRequestStatus::Withdrawn)
        ->and(($this->in)(fn () => App\Domains\Bookings\Models\Booking::query()->count()))->toBe(0);
});

it('never tells the guest a change was sent unless a tool sent it (issue 7)', function (): void {
    HotelAssistantAgent::fake([
        aiReply('Votre demande de modification a été transmise à la réception.', ['intent' => 'modification_or_cancellation']),
        aiReply('Votre demande de modification a été transmise à la réception.', ['intent' => 'modification_or_cancellation']),
    ]);

    $result = ($this->in)(fn () => app(AssistantEngine::class)->respond([AssistantTurn::guest('Changez mes dates')], $this->conversation->id));

    expect(collect($result->guardrails)->firstWhere('check', 'change_really_sent')['passed'])->toBeFalse();
});

it('finds a waiting request when the guest changes it, and replaces only that one (issues 3, 7, 10)', function (): void {
    $first = ($this->request)();
    $second = ($this->request)('2027-05-10', '2027-05-12');

    $found = ($this->tool)(QuoteBookingChange::class, ['booking_reference' => $second->reference, 'check_in' => '2027-05-24', 'check_out' => '2027-05-26']);
    expect($found['is_request'])->toBeTrue()->and($found['next_step'])->toContain('replaces_reference="'.$second->reference.'"');

    HotelAssistantAgent::fake([
        new ToolCall('r', 'request_booking', ['guest_name' => 'Pooja Test', 'category_code' => 'EXE', 'check_in' => '2027-05-24', 'check_out' => '2027-05-26', 'adults' => 2, 'replaces_reference' => $second->reference]),
        aiReply('Votre nouvelle demande a été transmise à la réception.', ['intent' => 'booking_request']),
    ]);
    ($this->in)(fn () => app(AssistantEngine::class)->respond([AssistantTurn::guest('Oui')], $this->conversation->id));

    expect(($this->in)(fn () => $first->fresh()->status))->toBe(BookingRequestStatus::Pending)
        ->and(($this->in)(fn () => $second->fresh()->status))->toBe(BookingRequestStatus::Withdrawn)
        ->and(($this->in)(fn () => BookingRequest::query()->where('status', 'pending')->whereDate('check_in', '2027-05-24')->exists()))->toBeTrue();
});

it('asks whether a new stay close to a booking is a change or an extra booking (issue 4)', function (): void {
    book($this->hotel, $this->exe, '2027-05-12', '2027-05-14', phone: '+2250700000009');

    $result = ($this->tool)(App\Domains\Assistant\Engine\Tools\RequestBooking::class, ['guest_name' => 'Pooja Test', 'category_code' => 'EXE', 'check_in' => '2027-05-17', 'check_out' => '2027-05-19', 'adults' => 2]);

    expect($result['reason'])->toBe('possible_duplicate')->and($result['message'])->toContain('quote_booking_change');
});

it('says a cancelled booking is already cancelled (issue 6)', function (): void {
    $booking = book($this->hotel, $this->exe, '2027-05-10', '2027-05-12', phone: '+2250700000009');
    ($this->in)(fn () => app(BookingLifecycle::class)->cancel($booking, 'test'));

    $change = ($this->tool)(QuoteBookingChange::class, ['booking_reference' => $booking->reference, 'check_in' => '2027-05-20', 'check_out' => '2027-05-22']);
    $cancel = ($this->tool)(CancelMyBooking::class, ['booking_reference' => $booking->reference, 'confirm' => false]);

    expect($change['already_cancelled'])->toBeTrue()->and($change['sent_to_reception'])->toBeFalse()
        ->and($cancel['already_cancelled'])->toBeTrue();
});

it('withdraws the change request when the guest goes back to the booked dates (issue 4)', function (): void {
    $booking = book($this->hotel, $this->exe, '2027-05-10', '2027-05-12', phone: '+2250700000009');
    ($this->tool)(QuoteBookingChange::class, ['booking_reference' => $booking->reference, 'check_in' => '2027-05-17', 'check_out' => '2027-05-19', 'send_to_reception' => true]);
    expect(($this->in)(fn () => BookingChangeRequest::query()->where('status', 'pending')->count()))->toBe(1);

    $back = ($this->tool)(QuoteBookingChange::class, ['booking_reference' => $booking->reference, 'check_in' => '2027-05-10', 'check_out' => '2027-05-12', 'send_to_reception' => true]);

    expect($back['no_change'])->toBeTrue()
        ->and(($this->in)(fn () => BookingChangeRequest::query()->where('status', 'pending')->count()))->toBe(0);
});

it('closes change requests when the booking is cancelled, and Apply on one says why (issues 5, 11)', function (): void {
    $booking = book($this->hotel, $this->exe, '2027-05-10', '2027-05-12', phone: '+2250700000009');
    ($this->tool)(QuoteBookingChange::class, ['booking_reference' => $booking->reference, 'check_in' => '2027-05-17', 'check_out' => '2027-05-19', 'send_to_reception' => true]);
    $change = ($this->in)(fn () => BookingChangeRequest::query()->sole());

    ($this->in)(fn () => app(BookingLifecycle::class)->cancel($booking, 'guest'));

    expect(($this->in)(fn () => $change->fresh()->status))->toBe('withdrawn')
        ->and(($this->in)(fn () => app(BookingChangeRequests::class)->pending()))->toHaveCount(0);

    // An older card still open for a cancelled booking: Apply closes it with a message.
    ($this->in)(fn () => $change->forceFill(['status' => 'pending'])->save());
    asStaffOf($this->hotel, staffMember($this->hotel, SystemRole::Manager))
        ->post(route('hotel.change-requests.apply', $change))
        ->assertRedirect()
        ->assertSessionHas('inertia.flash_data.toast.type', 'error');

    expect(($this->in)(fn () => $change->fresh()->status))->toBe('withdrawn')
        ->and(($this->in)(fn () => $booking->fresh()->status))->toBe(BookingStatus::Cancelled);
});
