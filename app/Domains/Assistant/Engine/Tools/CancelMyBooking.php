<?php

declare(strict_types=1);

namespace App\Domains\Assistant\Engine\Tools;

use App\Domains\Ai\Models\HotelAssistantSettings;
use App\Domains\BookingRequests\BookingChangeRequests;
use App\Domains\BookingRequests\BookingRequest;
use App\Domains\BookingRequests\BookingRequestService;
use App\Domains\BookingRequests\BookingRequestStatus;
use App\Domains\Bookings\BookingLifecycle;
use App\Domains\Bookings\BookingStatus;
use App\Domains\Bookings\Exceptions\BookingActionNotAllowed;
use App\Domains\Bookings\GuestBookings;
use App\Domains\Bookings\Models\Booking;
use App\Domains\Conversations\Models\Conversation;
use App\Domains\Deposits\DepositPolicy;
use App\Domains\Tenancy\HotelClock;
use App\Domains\Tenancy\TenantContext;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Cache;

/**
 * 0.39.0: the guest cancels their own booking on WhatsApp, within the
 * hotel's free cancellation time ("refunded if cancelled at least N days
 * before arrival", set on the Deposits page). The rooms are freed at once
 * for other guests and any payment is refunded by the usual deposit rule.
 *
 * Two steps, so a misunderstood message never cancels a stay: the first
 * call (confirm=false) describes the booking and remembers that the guest
 * was asked; only a second call within 30 minutes, after the guest said
 * yes, cancels it. Only bookings of this WhatsApp number can be found.
 */
final class CancelMyBooking extends AssistantTool
{
    private const CONFIRM_MINUTES = 30;

    public function name(): string
    {
        return 'cancel_booking';
    }

    public function description(): string
    {
        return 'Cancel the guest\'s own booking when they ask to cancel. First call it with confirm=false: it says whether the guest may cancel it themselves and what happens to any payment; repeat that to the guest and ask them to confirm. Only after the guest clearly says yes, call it again with confirm=true. If it answers allowed=false, follow its next_step (reception handles it).';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'booking_reference' => $schema->string()->description('The booking or request reference the guest gave (e.g. CTH-26-0008 or R-ABC123), exactly as written'),
            'check_in' => $schema->string()->description('Arrival date of the booking or request to cancel, YYYY-MM-DD, when the guest gives dates instead of a reference'),
            'confirm' => $schema->boolean()->description('true only after the guest confirmed the cancellation')->required(),
        ];
    }

    /**
     * 0.40.5: this guest's booking or request with that reference, when it is
     * no longer active (cancelled, withdrawn, declined, expired).
     *
     * @return array<string, mixed>|null
     */
    public static function alreadyClosed(Conversation $conversation, string $reference): ?array
    {
        $booking = app(GuestBookings::class)->forConversation($conversation, [BookingStatus::Cancelled, BookingStatus::NoShow, BookingStatus::CheckedOut])->firstWhere('reference', $reference);
        if ($booking !== null) {
            return [
                'found' => true, 'already_cancelled' => $booking->status === BookingStatus::Cancelled, 'reference' => $reference,
                'status' => $booking->status->value,
                'next_step' => 'Tell the guest that booking '.$reference.' is already '.($booking->status === BookingStatus::Cancelled ? 'cancelled' : 'closed ('.$booking->status->value.')').': nothing can be changed or cancelled on it. Offer a new booking if they want one.',
            ];
        }

        $request = BookingRequest::query()->where('conversation_id', $conversation->id)->where('reference', $reference)
            ->where('status', '!=', BookingRequestStatus::Pending->value)->first();
        if ($request !== null) {
            return [
                'found' => true, 'already_cancelled' => in_array($request->status, [BookingRequestStatus::Withdrawn, BookingRequestStatus::Declined, BookingRequestStatus::Expired], true),
                'reference' => $reference, 'status' => $request->status->value,
                'next_step' => $request->status === BookingRequestStatus::Approved
                    ? 'This request was approved and is now a booking: use my_bookings to find it.'
                    : 'Tell the guest that request '.$reference.' is no longer active ('.$request->status->value.'): nothing to cancel or change. Offer a new request if they want one.',
            ];
        }

        return null;
    }

    /**
     * 0.40.2 (TC103): a request reception has not answered yet. The guest
     * withdraws it after confirming; the held rooms go back on sale.
     *
     * @return array<string, mixed>
     */
    private function cancelRequest(BookingRequest $request, Conversation $conversation, bool $confirm): array
    {
        $key = "cancel-asked:{$conversation->id}:{$request->id}";

        if (! $confirm || ! Cache::has($key)) {
            Cache::put($key, true, now()->addMinutes(self::CONFIRM_MINUTES));

            return [
                'allowed' => true, 'cancelled' => false, 'is_request' => true,
                'reference' => $request->reference,
                'check_in' => $request->check_in->toDateString(), 'check_out' => $request->check_out->toDateString(),
                'payment_rule' => 'Nothing was paid: nothing to refund.',
                'next_step' => 'This is a booking request reception has not answered yet. Tell the guest which request (dates) will be cancelled and ask them to confirm. Call again with confirm=true only after a clear yes.',
            ];
        }

        try {
            app(BookingRequestService::class)->withdrawByGuest($request);
        } catch (\Throwable) {
            return ['cancelled' => false, 'next_step' => 'Reception has just answered this request. Pass the cancellation to reception (handover, reason "cancellation: '.$request->reference.'").'];
        }

        Cache::forget($key);

        return [
            'cancelled' => true, 'is_request' => true, 'reference' => $request->reference,
            'next_step' => 'Tell the guest their booking request is cancelled and nothing is owed. Do not hand over.',
        ];
    }

    protected function run(array $arguments): array
    {
        if ($this->context->isPractice()) {
            return ['practice' => true, 'cancelled' => false, 'note' => 'Practice screen: nothing was cancelled.'];
        }

        $conversation = Conversation::query()->with('contact')->find($this->context->conversationId);

        if ($conversation === null) {
            return ['found' => false, 'next_step' => 'No booking is linked to this WhatsApp number. Ask for the booking reference and pass the request to reception (handover, reason "cancellation: <reference>").'];
        }

        // 0.39.2: by the guest linked to this number or any guest with the same phone.
        $bookings = app(GuestBookings::class)->forConversation($conversation, [BookingStatus::Tentative, BookingStatus::Confirmed]);

        // 0.40.2 (TC103): requests reception has not answered yet count too.
        $requests = BookingRequest::query()->where('conversation_id', $conversation->id)
            ->where('status', BookingRequestStatus::Pending->value)
            ->whereDate('check_out', '>=', now()->toDateString())->orderBy('check_in')->get();

        $reference = strtoupper(trim((string) ($arguments['booking_reference'] ?? '')));
        $checkIn = trim((string) ($arguments['check_in'] ?? ''));
        $byDate = fn ($items) => $items->filter(fn ($item): bool => $item->check_in->toDateString() === $checkIn)->values();

        if ($reference !== '') {
            $booking = $bookings->firstWhere('reference', $reference);
            $request = $booking === null ? $requests->firstWhere('reference', $reference) : null;
        } elseif ($checkIn !== '') {
            $booking = $byDate($bookings)->count() === 1 ? $byDate($bookings)->first() : null;
            $request = $booking === null && $byDate($requests)->count() === 1 ? $byDate($requests)->first() : null;
        } else {
            $booking = $bookings->count() === 1 && $requests->isEmpty() ? $bookings->first() : null;
            $request = $requests->count() === 1 && $bookings->isEmpty() ? $requests->first() : null;
        }

        if ($request instanceof BookingRequest) {
            return $this->cancelRequest($request, $conversation, (bool) ($arguments['confirm'] ?? false));
        }

        if ($booking === null) {
            $list = [
                ...$bookings->map(fn (Booking $b): string => 'booking '.$b->reference.' ('.$b->check_in->toDateString().' to '.$b->check_out->toDateString().')')->all(),
                ...$requests->map(fn (BookingRequest $r): string => 'request '.$r->reference.' waiting for reception ('.$r->check_in->toDateString().' to '.$r->check_out->toDateString().')')->all(),
            ];

            // 0.40.5 (issue 6): a booking or request of this guest that is already cancelled is said so.
            if ($reference !== '' && ($done = $this->alreadyClosed($conversation, $reference)) !== null) {
                return $done;
            }

            // 0.40.2 (TC26): a reference that is not theirs is said to be not found, never swapped for another booking.
            if ($reference !== '') {
                return [
                    'found' => false,
                    'reference_asked' => $reference,
                    'next_step' => 'Tell the guest that no booking '.$reference.' was found for this WhatsApp number and ask them to check the reference. Do not offer or cancel another booking unless the guest asks about it.',
                    'other_bookings_of_this_number' => $list,
                ];
            }

            return [
                'found' => $list !== [],
                'bookings' => $list,
                'next_step' => $list === [] ? 'This WhatsApp number has no booking or request that can be cancelled. Say so; never invent one.' : 'Ask the guest which one they mean (reference or dates).',
            ];
        }

        $hotel = app(TenantContext::class)->hotel();
        $settings = HotelAssistantSettings::current();
        $locale = $this->context->locale !== '' ? $this->context->locale : $hotel->default_locale;
        $unpaid = $booking->status === BookingStatus::Tentative;
        // A tentative booking holds no payment: it can be released until the arrival day.
        $allowed = $unpaid
            ? HotelClock::today($hotel)->lt($booking->check_in)
            : DepositPolicy::refundable($booking, $settings, $hotel);

        if (! $allowed) {
            // 0.39.3: a cancellation request reception sees on the Today page.
            if ((bool) ($arguments['confirm'] ?? false)) {
                app(BookingChangeRequests::class)->requestCancellation($booking, $conversation, 'after the free cancellation time');
            }

            return [
                'allowed' => false,
                'reference' => $booking->reference,
                'sent_to_reception' => (bool) ($arguments['confirm'] ?? false),
                'next_step' => 'The free cancellation time for this booking is over, so the guest cannot cancel it alone: reception decides and confirms. If the guest has not yet confirmed they want to cancel, ask; when they say yes, call cancel_booking again with confirm=true and it is sent to reception. Set handover to true with the reason "cancellation: '.$booking->reference.'". Never say it is cancelled.',
            ];
        }

        $key = "cancel-asked:{$conversation->id}:{$booking->id}";

        if (! (bool) ($arguments['confirm'] ?? false) || ! Cache::has($key)) {
            Cache::put($key, true, now()->addMinutes(self::CONFIRM_MINUTES));

            return [
                'allowed' => true,
                'cancelled' => false,
                'reference' => $booking->reference,
                'check_in' => $booking->check_in->toDateString(),
                'check_out' => $booking->check_out->toDateString(),
                'payment_rule' => $unpaid ? 'Nothing was paid: nothing to refund.' : DepositPolicy::text($settings, $locale),
                'next_step' => 'Tell the guest which booking will be cancelled (reference and dates) and the payment rule, and ask them to confirm. Call again with confirm=true only after they clearly say yes.',
            ];
        }

        try {
            app(BookingLifecycle::class)->cancel($booking, (string) __('Cancelled by the guest on WhatsApp', locale: $hotel->default_locale));
        } catch (BookingActionNotAllowed $exception) {
            return ['cancelled' => false, 'message' => $exception->getMessage(), 'next_step' => 'Pass the request to reception (handover, reason "cancellation: '.$booking->reference.'").'];
        }

        Cache::forget($key);

        return [
            'cancelled' => true,
            'reference' => $booking->reference,
            'refund' => $unpaid ? 'none: nothing was paid' : 'any payment is refunded by the hotel, as in payment_rule',
            'payment_rule' => $unpaid ? null : DepositPolicy::text($settings, $locale),
            'next_step' => 'Tell the guest the booking is cancelled'.($unpaid ? '' : ' and that any payment made will be refunded as in payment_rule').'. Do not hand over.',
        ];
    }
}
