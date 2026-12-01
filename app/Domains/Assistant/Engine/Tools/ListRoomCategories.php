<?php

declare(strict_types=1);

namespace App\Domains\Assistant\Engine\Tools;

use App\Domains\Rooms\Models\RoomCategory;
use App\Domains\Tenancy\TenantContext;
use Illuminate\Contracts\JsonSchema\JsonSchema;

final class ListRoomCategories extends AssistantTool
{
    public function name(): string
    {
        return 'list_room_categories';
    }

    public function description(): string
    {
        return 'List the hotel\'s room categories with their code, capacity and amenities. No prices: use get_quote for prices.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [];
    }

    protected function run(array $arguments): array
    {
        $hotel = app(TenantContext::class)->hotel();

        // 0.40.2 (TC74): how many rooms the hotel has, so a group larger than
        // the hotel is told so at once.
        $categories = RoomCategory::query()->where('active', true)->withCount('rooms')->orderBy('sort_order')->orderBy('code')->get();

        return ['rooms_in_hotel' => (int) $categories->sum('rooms_count'), 'categories' => $categories
            ->map(fn (RoomCategory $c): array => [
                'code' => $c->code,
                'rooms_in_hotel' => (int) $c->rooms_count,
                'name' => $c->localizedName($this->context->locale, $hotel->default_locale),
                'max_adults' => $c->max_adults,
                'max_children' => $c->max_children,
                'max_guests' => $c->max_occupancy,
                'extra_bed' => $c->extra_bed_allowed,
                'amenities' => $c->amenities ?? [],
                'description' => $c->localizedDescription($this->context->locale, $hotel->default_locale),
            ])->values()->all()];
    }
}
