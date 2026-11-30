<?php

declare(strict_types=1);

namespace App\Domains\Restaurant;

enum TableBookingStatus: string
{
    case Requested = 'requested';
    case Confirmed = 'confirmed';
    case Arrived = 'arrived';
    case Finished = 'finished';
    case NoShow = 'no_show';
    case Cancelled = 'cancelled';
    case Declined = 'declined';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Requested => __('Waiting for staff'),
            self::Confirmed => __('Confirmed'),
            self::Arrived => __('Arrived'),
            self::Finished => __('Finished'),
            self::NoShow => __('No-show'),
            self::Cancelled => __('Cancelled'),
            self::Declined => __('Declined'),
            self::Expired => __('Expired'),
        };
    }

    /**
     * 0.40.1: the button that moves a booking to this status ("Cancel",
     * not the status name "Cancelled").
     */
    public function action(): string
    {
        return match ($this) {
            self::Requested => __('Back to waiting'),
            self::Confirmed => __('Confirm'),
            self::Arrived => __('Mark arrived'),
            self::Finished => __('Mark finished'),
            self::NoShow => __('Mark no-show'),
            self::Cancelled => __('Cancel'),
            self::Declined => __('Decline'),
            self::Expired => __('Expire'),
        };
    }

    /**
     * Statuses whose covers take seats.
     *
     * @return list<self>
     */
    public static function holdingSeats(): array
    {
        return [self::Requested, self::Confirmed, self::Arrived];
    }

    /**
     * @return list<self>
     */
    public function allowedNext(): array
    {
        return match ($this) {
            self::Requested => [self::Confirmed, self::Declined, self::Expired, self::Cancelled],
            self::Confirmed => [self::Arrived, self::NoShow, self::Cancelled],
            self::Arrived => [self::Finished],
            default => [],
        };
    }
}
