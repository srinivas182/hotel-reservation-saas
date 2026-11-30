<?php

declare(strict_types=1);

namespace App\Domains\Assistant\Engine\Tools;

use App\Domains\Conversations\Models\Conversation;
use App\Domains\Restaurant\Exceptions\TableNotPossible;
use App\Domains\Restaurant\Models\Outlet;
use App\Domains\Restaurant\Models\TableBooking;
use App\Domains\Restaurant\TableBookingStatus;
use App\Domains\Restaurant\TableRequests;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Throwable;

/**
 * Books a table. Small ordinary parties are confirmed by the system (which
 * sends the confirmation itself); others become a request for staff.
 */
final class BookTable extends AssistantTool
{
    public function name(): string
    {
        return 'book_table';
    }

    public function description(): string
    {
        return 'Book a table once the guest has chosen the outlet, date, time and number of people and given the name for the table. Ask for the name for this table (you may offer one you know: "Under the name X?"); never use a name from the guest\'s profile or a room booking without asking. The hotel system sends the guest the confirmation itself; never write that the table is confirmed, and never ask again for details already given after a booking.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'outlet' => $schema->string()->description('Outlet code from restaurant_availability')->required(),
            'date' => $schema->string()->description('YYYY-MM-DD')->required(),
            'time' => $schema->string()->description('HH:MM, one of the free times')->required(),
            'people' => $schema->integer()->required(),
            'guest_name' => $schema->string()->description('The name for the table, as the guest gave it')->required(),
            'name_given_by_guest' => $schema->boolean()->description('true only if the guest wrote this name for this table, or said yes to "Under the name X?"')->required(),
            'notes' => $schema->string()->description('Occasion or requests the guest mentioned'),
        ];
    }

    protected function run(array $arguments): array
    {
        if ($this->context->isPractice()) {
            return ['practice' => true, 'booked' => false, 'note' => 'Practice screen: no table was booked.'];
        }

        $outlet = Outlet::query()->where('public_slug', (string) ($arguments['outlet'] ?? ''))->where('active', true)->first();
        $conversation = Conversation::query()->with('contact.guest')->find($this->context->conversationId);

        try {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', (string) ($arguments['date'] ?? ''));
        } catch (Throwable) {
            $date = null;
        }

        if ($outlet === null || $conversation === null || ! $date instanceof CarbonImmutable || preg_match('/^\d{2}:\d{2}$/', (string) ($arguments['time'] ?? '')) !== 1) {
            return ['booked' => false, 'error' => 'Check the outlet code, date (YYYY-MM-DD) and time (HH:MM).'];
        }

        // 0.40.1 (RT-TC04): the name for the table is asked, not taken from a room booking.
        if (($arguments['name_given_by_guest'] ?? false) !== true) {
            return ['booked' => false, 'name_needed' => true, 'next_step' => 'Ask the guest under which name to book the table (you may offer the name you know: "Under the name X?"). Book only after they answer. Do not say anything is booked.'];
        }

        // 0.40.1 (RT-TC07): the same table is never booked twice for this guest.
        $existing = TableBooking::query()
            ->where('conversation_id', $conversation->id)->where('outlet_id', $outlet->id)
            ->whereDate('date', $date->toDateString())->where('time', (string) $arguments['time'])
            ->whereIn('status', [TableBookingStatus::Requested->value, TableBookingStatus::Confirmed->value])
            ->first();
        if ($existing !== null) {
            return [
                'booked' => $existing->status === TableBookingStatus::Confirmed,
                'already_booked' => true,
                'reference' => $existing->reference,
                'next_step' => 'This table is already booked for the guest (reference above): do not book it again and do not ask for its details again. '.($existing->status === TableBookingStatus::Confirmed ? 'The confirmation was sent to the guest.' : 'The restaurant team will reply soon.'),
            ];
        }

        try {
            $booking = app(TableRequests::class)->fromWhatsApp(
                $conversation,
                $outlet,
                $date,
                (string) $arguments['time'],
                max(1, (int) ($arguments['people'] ?? 1)),
                (string) ($arguments['guest_name'] ?? ''),
                isset($arguments['notes']) && trim((string) $arguments['notes']) !== '' ? (string) $arguments['notes'] : null,
            );
        } catch (TableNotPossible $e) {
            return ['booked' => false, 'reason' => $e->reason, 'message' => $e->getMessage()];
        }

        return $booking->status === TableBookingStatus::Confirmed
            ? ['booked' => true, 'reference' => $booking->reference, 'next_step' => 'Tell the guest the hotel is sending the confirmation now. Do NOT write that it is confirmed, and do not ask for any detail again: the table is booked.']
            : ['booked' => false, 'request_sent' => true, 'reference' => $booking->reference, 'next_step' => 'Tell the guest the request was sent to the restaurant team, who will reply soon.'];
    }
}
