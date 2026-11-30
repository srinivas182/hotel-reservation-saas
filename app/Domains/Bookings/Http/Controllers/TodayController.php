<?php

declare(strict_types=1);

namespace App\Domains\Bookings\Http\Controllers;

use App\Domains\Audit\Audit;
use App\Domains\Availability\AvailabilityService;
use App\Domains\BookingRequests\BookingRequestPresenter;
use App\Domains\Bookings\FrontDesk;
use App\Domains\Bookings\Models\Booking;
use App\Domains\Bookings\Models\BookingRoom;
use App\Domains\Bookings\Models\RegisterCheck;
use App\Domains\Rooms\Models\RoomCategory;
use App\Domains\Tenancy\TenantContext;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The Today screen: reception's home.
 */
final class TodayController extends Controller
{
    public function __construct(
        private readonly TenantContext $context,
        private readonly FrontDesk $desk,
    ) {}

    public function index(Request $request, AvailabilityService $availability, BookingRequestPresenter $requests): Response
    {
        $hotel = $this->context->hotel();
        // 0.40.1: names in the language of the person using the screen.
        $locale = app()->getLocale();
        $today = $this->desk->today();

        $categories = RoomCategory::query()->where('active', true)->orderBy('sort_order')->orderBy('code')->get();
        $ids = array_values(array_map('strval', $categories->pluck('id')->all()));
        $tonight = $ids === [] ? [] : $availability->forRange($ids, $today, $today);

        $arrivals = $this->desk->arrivals();
        $departures = $this->desk->departures();
        $board = app(\App\Domains\Arrivals\ArrivalBoard::class);
        $answers = $board->answers($arrivals);
        $pendingRequests = $request->user()?->can('booking_requests.decide') === true ? $requests->pendingModels() : null;
        $suggestions = $this->desk->suggestionsFor($arrivals);

        $present = fn (Booking $booking, bool $suggest = false): array => [
            'id' => $booking->id,
            'reference' => $booking->reference,
            'status' => $booking->status->value,
            'status_label' => $booking->status->label(),
            'guest' => $booking->guest?->name(),
            'phone' => $booking->guest?->phone_e164,
            'category' => $booking->category?->localizedName($locale, $locale),
            'check_in' => $booking->check_in->toDateString(),
            'check_out' => $booking->check_out->toDateString(),
            'rooms' => $booking->rooms,
            'room_numbers' => $booking->bookingRooms->map(fn (BookingRoom $line): ?string => $line->room?->number)->filter()->values()->all(),
            'tentative_until' => $booking->tentative_until?->setTimezone($hotel->timezone)->format('Y-m-d H:i'),
            'overdue' => $booking->check_out->lt($today),
            'suggested_rooms' => $suggest ? (object) ($suggestions[$booking->id] ?? []) : null,
        ];

        $check = RegisterCheck::query()->with('checker')->where('night', $today->toDateString())->latest('id')->first();

        /** @var \Carbon\CarbonImmutable $localized */
        $localized = $today->locale($locale);

        return Inertia::render('hotel/today', [
            'setup' => request()->user()?->can('hotel.settings.manage') === true ? (function (): ?array {
                $summary = app(\App\Domains\Onboarding\SetupChecklist::class)->summary();

                return $summary['complete'] ? null : $summary;
            })() : null,
            'date' => $today->toDateString(),
            'dateLabel' => $localized->isoFormat('dddd D MMMM YYYY'),
            'arrivals' => $arrivals->map(fn (Booking $b): array => [...$present($b, true), 'arrival' => $answers[$b->id] ?? null])->values(),
            // Sprint G: tomorrow's guests and their answer to the arrival card.
            'tomorrow' => $board->tomorrow(),
            'inHouse' => $this->desk->inHouse()->map(fn (Booking $b): array => $present($b))->values(),
            'departures' => $departures->map(fn (Booking $b): array => $present($b))->values(),
            'noShows' => $this->desk->possibleNoShows()->map(fn (Booking $b): array => $present($b))->values(),
            'tentative' => $this->desk->tentativeDueSoon()->map(fn (Booking $b): array => $present($b))->values(),
            'freeTonight' => $categories->map(fn (RoomCategory $category): array => [
                'name' => $category->localizedName($locale, $locale),
                'available' => $tonight[$category->id][$today->toDateString()]['available'] ?? 0,
                'sellable' => $tonight[$category->id][$today->toDateString()]['sellable'] ?? 0,
            ])->values(),
            'board' => $this->desk->roomsBoard(),
            // Sprint E: the single most urgent thing, and the shift checklists.
            'nextUp' => $request->user() instanceof User ? app(\App\Domains\Workspace\NextUp::class)->for($request->user(), $arrivals, $departures, $pendingRequests) : null,
            'checklists' => app(\App\Domains\Workspace\ShiftChecklists::class)->forDay(),
            'requests' => $pendingRequests === null ? [] : $requests->presentAll($pendingRequests),
            // 0.39.3: guests' changes and cancellations of their bookings.
            'changeRequests' => $pendingRequests === null ? [] : app(\App\Domains\BookingRequests\BookingChangeRequests::class)->pending()
                ->map(fn (\App\Domains\BookingRequests\BookingChangeRequest $r): array => [
                    'id' => $r->id,
                    'kind' => $r->kind,
                    'booking_id' => $r->booking_id,
                    'reference' => $r->booking->reference,
                    'guest' => $r->booking->guest?->name(),
                    'category' => $r->booking->category?->localizedName($locale, $locale),
                    'check_in' => $r->booking->check_in->toDateString(),
                    'check_out' => $r->booking->check_out->toDateString(),
                    'summary' => $r->summary,
                    'current_total' => \App\Domains\Finance\Money\MoneyFormatter::format(\Brick\Money\Money::ofMinor($r->current_total_minor, $r->currency), $locale),
                    'new_total' => $r->new_total_minor === null ? null : \App\Domains\Finance\Money\MoneyFormatter::format(\Brick\Money\Money::ofMinor($r->new_total_minor, $r->currency), $locale),
                    'asked_at' => $r->created_at?->setTimezone($hotel->timezone)->format('Y-m-d H:i'),
                    'conversation_id' => $r->conversation_id,
                ])->values(),
            'categories' => $categories->map(fn (RoomCategory $c): array => ['id' => $c->id, 'name' => $c->localizedName($locale, $locale)])->values(),
            'registerCheck' => $check === null ? null : [
                'matches' => $check->matches,
                'notes' => $check->notes,
                'by' => $check->checker?->name,
                'at' => $check->created_at?->setTimezone($hotel->timezone)->format('H:i'),
            ],
            'can' => [
                'frontdesk' => $request->user()?->can('bookings.frontdesk') === true,
                'manage' => $request->user()?->can('bookings.manage') === true,
                'create' => $request->user()?->can('bookings.create') === true,
                'decide' => $request->user()?->can('booking_requests.decide') === true,
                'override_price' => $request->user()?->can('bookings.override_price') === true,
            ],
        ]);
    }

    public function registerCheck(Request $request, #[CurrentUser] User $user): RedirectResponse
    {
        $data = $request->validate([
            'matches' => ['required', 'boolean'],
            'notes' => [$request->boolean('matches') ? 'nullable' : 'required', 'nullable', 'string', 'max:1000'],
        ], ['notes.required' => __('Say what does not match.')]);

        $rooms = $this->desk->occupiedTonight();

        $check = RegisterCheck::query()->create([
            'night' => $this->desk->today(),
            'checked_by' => $user->id,
            'matches' => (bool) $data['matches'],
            'rooms' => $rooms,
            'notes' => $data['notes'] ?? null,
        ]);

        Audit::record('bookings.register_checked', $check->matches ? 'Register checked: matches' : 'Register checked: differences found', subject: $this->context->hotel(), causer: $user, properties: [
            'night' => $check->night->toDateString(),
            'matches' => $check->matches,
            'rooms' => $rooms,
            'notes' => $check->notes,
        ]);

        Inertia::flash('toast', ['type' => $check->matches ? 'success' : 'warning', 'message' => $check->matches ? __('Register check saved.') : __('Differences recorded. Please correct the bookings.')]);

        return back();
    }
}
