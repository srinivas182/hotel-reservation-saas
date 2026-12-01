<?php

declare(strict_types=1);

use App\Domains\Ai\Models\HotelAssistantSettings;
use App\Domains\Assistant\Engine\AssistantEngine;
use App\Domains\Assistant\Engine\AssistantTurn;
use App\Domains\Assistant\Engine\HotelAssistantAgent;
use App\Domains\Assistant\Engine\ToolContext;
use App\Domains\Assistant\Engine\Tools\CancelMyBooking;
use App\Domains\Assistant\Engine\Tools\GetQuote;
use App\Domains\Assistant\Engine\Tools\ListRoomCategories;
use App\Domains\Assistant\Engine\Tools\MyBookings;
use App\Domains\BookingRequests\BookingRequest;
use App\Domains\BookingRequests\BookingRequestStatus;
use App\Domains\Conversations\CardNumberMask;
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
require_once __DIR__.'/../Availability/helpers.php';

/*
 * 0.40.2: Pooja's failed tests of 30 November.
 */
beforeEach(function (): void {
    configureMeta();
    Mail::fake();
    Queue::fake([ReplyToGuest::class]);
    Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.OUT']]])]);
    $this->travelTo('2026-11-30 10:00:00');
    ['hotel' => $this->hotel, 'exe' => $this->exe] = assistantHotel();
    $this->in = fn (callable $callback) => app(TenantContext::class)->run($this->hotel, $callback);
    ($this->in)(fn () => WhatsAppAccount::query()->create(['waba_id' => '9000', 'phone_number_id' => '5550001', 'status' => AccountStatus::Connected, 'token' => 't']));
    webhookPost($this, [inbound('wamid.p1', from: '2250700000009', name: 'Pooja')]);
    $this->conversation = ($this->in)(fn () => Conversation::query()->with('contact.guest')->sole());
    $this->tool = fn (string $class, array $arguments): array => ($this->in)(fn () => json_decode((string) (new $class(new ToolContext('en', $this->conversation->id)))->handle(new Request($arguments)), true));
});

it('asks for the number of guests instead of assuming one (TC19)', function (): void {
    $result = ($this->tool)(GetQuote::class, ['category_code' => 'EXE', 'check_in' => '2027-01-02', 'check_out' => '2027-01-04', 'adults' => 1, 'guests_given_by_guest' => false]);

    expect($result['need'])->toBe('number_of_guests')->and($result)->not->toHaveKey('total_to_pay');
});

it('never gives a total for more rooms than are free, but the price for the rooms free (TC21)', function (): void {
    $result = ($this->tool)(GetQuote::class, ['category_code' => 'EXE', 'check_in' => '2027-02-20', 'check_out' => '2027-02-22', 'adults' => 6, 'rooms' => 5, 'guests_given_by_guest' => true]);

    expect($result['bookable'])->toBeFalse()
        ->and($result)->not->toHaveKey('total_to_pay')
        ->and($result['fewer_rooms']['rooms_free'])->toBe(3)
        ->and($result['fewer_rooms']['total_for_the_rooms_free'])->toBeString()
        ->and($result['next_step'])->toContain('Never give a total for 5 rooms');
});

it('explains how a total is made and says when there are no taxes (TC66, TC67)', function (): void {
    $result = ($this->tool)(GetQuote::class, ['category_code' => 'EXE', 'check_in' => '2027-01-02', 'check_out' => '2027-01-04', 'adults' => 2, 'guests_given_by_guest' => true]);

    expect($result['how_the_total_is_made'])->toContain(' × ')
        ->and($result['taxes'])->toBe([])
        ->and($result['taxes_note'])->toContain('never mention taxes');
});

it('says how many rooms the hotel has (TC74)', function (): void {
    $result = ($this->tool)(ListRoomCategories::class, []);

    expect($result['rooms_in_hotel'])->toBe(3)->and($result['categories'][0]['rooms_in_hotel'])->toBe(3);
});

it('says an unknown reference is not found instead of offering another booking (TC26)', function (): void {
    $result = ($this->tool)(CancelMyBooking::class, ['booking_reference' => 'ABC12345', 'confirm' => false]);

    expect($result['found'])->toBeFalse()
        ->and($result['reference_asked'])->toBe('ABC12345')
        ->and($result['next_step'])->toContain('no booking ABC12345 was found');
});

it('lets the guest cancel a request reception has not answered yet (TC103)', function (): void {
    HotelAssistantAgent::fake([
        new ToolCall('c1', 'request_booking', ['guest_name' => 'Pooja Test', 'category_code' => 'EXE', 'check_in' => '2027-01-10', 'check_out' => '2027-01-12', 'adults' => 2]),
        aiReply('Votre demande a été transmise à la réception.', ['intent' => 'booking_request']),
    ]);
    ($this->in)(fn () => app(AssistantEngine::class)->respond([AssistantTurn::guest('Réservez pour Pooja Test')], $this->conversation->id));
    $request = ($this->in)(fn () => BookingRequest::query()->sole());
    expect($request->status)->toBe(BookingRequestStatus::Pending);

    expect(($this->tool)(MyBookings::class, [])['requests_waiting_for_reception'][0]['reference'])->toBe($request->reference);

    $ask = ($this->tool)(CancelMyBooking::class, ['check_in' => '2027-01-10', 'confirm' => false]);
    expect($ask['is_request'])->toBeTrue()->and($ask['cancelled'])->toBeFalse();

    $done = ($this->tool)(CancelMyBooking::class, ['check_in' => '2027-01-10', 'confirm' => true]);
    expect($done['cancelled'])->toBeTrue()
        ->and(($this->in)(fn () => $request->fresh()->status))->toBe(BookingRequestStatus::Withdrawn)
        ->and(availableNights($this->hotel, $this->exe, '2027-01-10', '2027-01-12'))->toBe(['2027-01-10' => 3, '2027-01-11' => 3, '2027-01-12' => 3]);
});

it('writes a reply again when it came in another language than the guest\'s (TC108)', function (): void {
    HotelAssistantAgent::fake([
        aiReply('Bonjour, la chambre Standard est disponible.', ['language' => 'fr']),
        aiReply('Hello, the Standard room is available.', ['language' => 'en']),
    ]);

    $result = ($this->in)(fn () => app(AssistantEngine::class)->respond([AssistantTurn::guest('Standard room, same dates. How much?')], $this->conversation->id, guestLanguage: 'en'));

    expect($result->language)->toBe('en')->and($result->attempts)->toBe(2);
});

it('masks a card number cut short next to the word card (TC124)', function (): void {
    expect(CardNumberMask::mask('My card number is 4242 4242 4242, expiry 12/28.'))->toBe('My card number is ••••••••4242, expiry ••/••.')
        ->and(CardNumberMask::mask('2 adults on 12/01, phone 0700000001'))->toBe('2 adults on 12/01, phone 0700000001');
});

it('never promises an events team when the hotel has no Events module (TC145)', function (): void {
    $prompt = fn (): string => ($this->in)(function (): string {
        app(App\Domains\Platform\Features\Features::class)->forget();

        return app(AssistantEngine::class)->instructions(HotelAssistantSettings::current(), ['fr', 'en'], null, '');
    });

    expect($prompt())->toContain('the events team prepares the quote');

    App\Domains\Platform\Features\FeatureFlag::query()->updateOrCreate(['key' => 'whatsapp_events'], ['mode' => 'off']);

    expect($prompt())->toContain('this hotel does not take event bookings through you')
        ->and($prompt())->not->toContain('the events team prepares the quote');
});

it('says a date has passed before asking anything else (0.40.4, TC72)', function (): void {
    $result = ($this->tool)(GetQuote::class, ['category_code' => 'EXE', 'check_in' => '2026-11-12', 'check_out' => '2026-11-14', 'adults' => 1, 'guests_given_by_guest' => false]);

    expect($result['problem'])->toBe('date_passed')->and($result['next_step'])->toContain('has already passed');
});

it('gives the real number of rooms in the instructions, over the hotel information (0.40.4, TC74)', function (): void {
    $prompt = ($this->in)(fn () => app(AssistantEngine::class)->instructions(HotelAssistantSettings::current(), ['fr', 'en'], null, 'Notre hôtel compte 40 chambres.'));

    expect($prompt)->toContain('Rooms in the hotel: 3 in total (Exécutive 3)');
});

it('lets the bot quote back an amount the hotel already gave (0.40.4, TC67)', function (): void {
    HotelAssistantAgent::fake([aiReply('Le prix est passé de 50 000 XOF à 60 000 XOF car vous êtes maintenant 3 adultes. Nous ne pouvons pas aligner le prix d’un autre hôtel.', ['intent' => 'price_question'])]);

    $result = ($this->in)(fn () => app(AssistantEngine::class)->respond([
        AssistantTurn::guest('Prix pour 2 adultes ?'),
        AssistantTurn::hotel('Le total est de 50 000 XOF.'),
        AssistantTurn::hotel('Pour 3 adultes, le total est de 60 000 XOF.'),
        AssistantTurn::guest('Pourquoi le prix a changé ? Un autre hôtel fait 45 000 XOF.'),
    ], $this->conversation->id));

    expect($result->handover)->toBeFalse()->and($result->attempts)->toBe(1);
});
