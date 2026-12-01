<?php

declare(strict_types=1);

namespace App\Domains\Assistant\Engine\Tools;

use App\Domains\Deposits\Deposits;
use App\Domains\Finance\Money\MoneyFormatter;
use App\Domains\Finance\Taxes\TaxBreakdown;
use App\Domains\Finance\Taxes\TaxLine;
use App\Domains\Rates\Coupons\CouponNotValid;
use App\Domains\Rates\Coupons\Coupons;
use App\Domains\Rates\Quote\QuoteIssue;
use App\Domains\Rates\Quote\QuoteService;
use App\Domains\Rates\Quote\StayRequest;
use App\Domains\Rooms\Models\RoomCategory;
use App\Domains\Tenancy\TenantContext;
use Brick\Money\Money;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Throwable;

/**
 * The exact price of a stay from the quote engine. Every amount it returns
 * is added to the amounts the reply is allowed to state.
 */
final class GetQuote extends AssistantTool
{
    public function name(): string
    {
        return 'get_quote';
    }

    public function description(): string
    {
        return 'Exact price of a stay from the hotel\'s rates, with taxes, how the total is made and any reason it cannot be booked. Always use this before stating any price. Only call it with the number of guests the guest gave: if they did not say, set guests_given_by_guest=false (it then tells you to ask).';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'category_code' => $schema->string()->description('Room category code from list_room_categories')->required(),
            'check_in' => $schema->string()->description('Arrival date, YYYY-MM-DD')->required(),
            'check_out' => $schema->string()->description('Departure date, YYYY-MM-DD')->required(),
            'adults' => $schema->integer()->description('Number of adults, as the guest said')->required(),
            'guests_given_by_guest' => $schema->boolean()->description('true only if the guest said how many adults (and children) will stay; never assume 1 or 2')->required(),
            'children_ages' => $schema->array()->items($schema->integer())->description('Ages of children, if any'),
            'rooms' => $schema->integer()->description('Number of rooms, default 1'),
            'breakfast' => $schema->boolean()->description('Whether breakfast is wanted'),
            'extra_bed' => $schema->boolean()->description('Whether an extra bed is wanted'),
            'coupon_code' => $schema->string()->description('A discount code the guest gave, if any'),
        ];
    }

    protected function run(array $arguments): array
    {
        $hotel = app(TenantContext::class)->hotel();
        $category = RoomCategory::query()->where('code', strtoupper((string) ($arguments['category_code'] ?? '')))->first();

        if ($category === null) {
            return ['error' => 'Unknown room category code. Use list_room_categories.'];
        }

        try {
            $checkIn = CarbonImmutable::createFromFormat('!Y-m-d', (string) ($arguments['check_in'] ?? ''));
            $checkOut = CarbonImmutable::createFromFormat('!Y-m-d', (string) ($arguments['check_out'] ?? ''));
        } catch (Throwable) {
            return ['error' => 'Dates must be YYYY-MM-DD.'];
        }

        if ($checkIn === null || $checkOut === null) {
            return ['error' => 'Dates must be YYYY-MM-DD.'];
        }

        // 0.40.4 (TC72): a date that has passed is said first, before anything else is asked.
        $today = \App\Domains\Tenancy\HotelClock::today($hotel);
        if ($checkIn->lt($today)) {
            return [
                'problem' => 'date_passed',
                'check_in' => $checkIn->toDateString(),
                'today' => $today->toDateString(),
                'next_step' => 'Tell the guest that '.$checkIn->toDateString().' has already passed (today is '.$today->toDateString().'). If they wrote a date like 12/11, say how you read it (day/month) and ask which date they mean. Ask for new dates before anything else.',
            ];
        }

        // 0.40.2 (TC19, TC72): the number of guests is asked, never assumed.
        if (($arguments['guests_given_by_guest'] ?? true) === false) {
            return ['need' => 'number_of_guests', 'next_step' => 'Ask the guest how many adults will stay, and the age of each child, before giving any price. Do not assume 1 or 2.'];
        }

        $rooms = max(1, (int) ($arguments['rooms'] ?? 1));
        $quote = app(QuoteService::class)->quote(new StayRequest(
            categoryId: $category->id,
            checkIn: $checkIn,
            checkOut: $checkOut,
            adults: max(1, (int) ($arguments['adults'] ?? 1)),
            childAges: array_values(array_map(fn ($age): int => max(0, min(17, (int) $age)), (array) ($arguments['children_ages'] ?? []))),
            rooms: $rooms,
            breakfast: (bool) ($arguments['breakfast'] ?? false),
            extraBed: (bool) ($arguments['extra_bed'] ?? false),
        ));

        $format = function (Money $money) use ($hotel): string {
            $this->context->allowMoney($money);

            return MoneyFormatter::format($money, $this->context->locale !== '' ? $this->context->locale : $hotel->default_locale);
        };

        $taxes = fn (?TaxBreakdown $b): array => $b === null ? [] : array_map(fn (TaxLine $line): array => [
            'name' => $line->rate->localizedName($this->context->locale, $hotel->default_locale),
            'amount' => $format($line->amount),
            'included_in_price' => $line->inclusive,
        ], $b->lines);

        // 0.31: a coupon the guest gave, and the two ways to pay.
        $total = $quote->total;
        $coupon = null;
        if (trim((string) ($arguments['coupon_code'] ?? '')) !== '') {
            try {
                $found = app(Coupons::class)->check((string) $arguments['coupon_code'], (int) round($checkIn->diffInDays($checkOut)));
                $off = app(Coupons::class)->discount($found, $total);
                $total = $total->minus($off);
                $coupon = ['code' => $found->code, 'valid' => true, 'discount' => $format($off)];
            } catch (CouponNotValid $e) {
                $coupon = ['code' => (string) $arguments['coupon_code'], 'valid' => false, 'reason' => $e->getMessage()];
            }
        }
        // 0.40.2 (TC21): fewer rooms free than asked. The total for all the
        // rooms asked is not a price the guest can book, so it is not given;
        // the price for the rooms that are free is.
        $fewerRooms = null;
        $shortOfRooms = collect($quote->issues)->first(fn (QuoteIssue $i): bool => $i->code === 'not_available');
        if ($shortOfRooms !== null) {
            $free = $quote->nights === [] ? 0 : (int) min(array_column($quote->nights, 'available'));
            if ($free >= 1 && $free < $rooms) {
                $smaller = app(QuoteService::class)->quote(new StayRequest(
                    categoryId: $category->id, checkIn: $checkIn, checkOut: $checkOut,
                    adults: max($free, min((int) ($arguments['adults'] ?? 1), $free * $category->max_adults)),
                    childAges: [], rooms: $free,
                    breakfast: (bool) ($arguments['breakfast'] ?? false), extraBed: (bool) ($arguments['extra_bed'] ?? false),
                ));
                if ($smaller->bookable()) {
                    $fewerRooms = ['rooms_free' => $free, 'total_for_the_rooms_free' => $format($smaller->total), 'note' => 'Only '.$free.' room(s) of this category are free on every night. This total is for '.$free.' room(s); ask whether the guest wants them, how the guests share them, or another category for the others.'];
                }
            } else {
                $fewerRooms = ['rooms_free' => $free];
            }
        }

        $deposits = app(Deposits::class);
        $prepay = $deposits->prepayPrice($total->getMinorAmount()->toInt(), $total->getCurrency()->getCurrencyCode());
        $lines = array_values(array_filter($quote->lines, fn (array $l): bool => $l['amount']->isPositive() || $l['code'] === 'breakfast_included'));
        $roomTaxes = [...$taxes($quote->roomTaxes), ...$taxes($quote->breakfastTaxes)];

        if ($shortOfRooms !== null) {
            return [
                'category' => $category->localizedName($this->context->locale, $hotel->default_locale),
                'check_in' => $checkIn->toDateString(),
                'check_out' => $checkOut->toDateString(),
                'bookable' => false,
                'rooms_asked' => $rooms,
                'problems' => array_map(fn (QuoteIssue $i): array => ['code' => $i->code, 'message' => $i->message], $quote->issues),
                'nights' => array_map(fn (array $n): array => ['date' => $n['date'], 'price_per_room' => $format($n['rate']), 'rooms_free' => $n['available']], $quote->nights),
                'fewer_rooms' => $fewerRooms,
                'next_step' => 'Say clearly that only the rooms_free of this category are free (not '.$rooms.'), give total_for_the_rooms_free if present, and offer other categories (check_availability) for the rest. Never give a total for '.$rooms.' rooms.',
            ];
        }

        return [
            'category' => $category->localizedName($this->context->locale, $hotel->default_locale),
            'check_in' => $checkIn->toDateString(),
            'check_out' => $checkOut->toDateString(),
            'bookable' => $quote->bookable(),
            'problems' => array_map(fn (QuoteIssue $i): array => ['code' => $i->code, 'message' => $i->message], $quote->issues),
            'rooms' => $rooms,
            // Per room and per night; with several rooms, also the night for all of them, so the reply never multiplies.
            'nights' => array_map(fn (array $n): array => ['date' => $n['date'], 'price_per_room' => $format($n['rate'])] + ($rooms > 1 ? ['price_all_rooms' => $format($n['rate']->multipliedBy($rooms))] : []) + ['rooms_free' => $n['available']], $quote->nights),
            'lines' => array_map(fn (array $l): array => ['item' => $l['label'], 'quantity' => $l['quantity'], 'amount' => $format($l['amount'])], $quote->lines),
            // 0.40.2 (TC66, TC67): how the total is made, to explain a price.
            'how_the_total_is_made' => implode(' + ', array_map(fn (array $l): string => $l['label'].' '.$l['quantity'].' × '.$format($l['unit']).' = '.$format($l['amount']), $lines)),
            // 0.40.4 (TC66): the breakdown goes with every total, so a change of price is never a surprise.
            'next_step' => 'Give the total together with how_the_total_is_made in one short line (nights × nightly price, extra guests, breakfast = total). If the price changed since your last quote, say what changed it.',
            'subtotal' => $format($quote->subtotal),
            'taxes' => $roomTaxes,
            'taxes_note' => $roomTaxes === [] ? 'No taxes apply to this stay: never mention taxes.' : null,
            'total_to_pay' => $format($total),
            'coupon' => $coupon,
            'payment_options' => $prepay === null ? null : [
                'pay_now_online' => $format(Money::ofMinor($prepay, $total->getCurrency())),
                'pay_now_discount_percent' => $deposits->prepayPercent(),
                'pay_at_hotel' => $format($total),
                // 0.36: how the guest can pay now (from the payment link reception sends).
                'pay_now_ways' => $deposits->payNowWays(),
                'note' => 'The guest chooses after reception approves the booking: paying the whole stay now (pay_now_ways) costs pay_now_online; paying at the hotel costs pay_at_hotel. A bank transfer must arrive within 48 hours and at least 2 days before arrival.',
            ],
        ];
    }
}
