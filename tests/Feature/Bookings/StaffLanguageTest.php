<?php

declare(strict_types=1);

use App\Domains\Access\SystemRole;
use App\Domains\Restaurant\TableBookingStatus;
use App\Domains\Tenancy\Models\Hotel;

require_once __DIR__.'/helpers.php';
require_once __DIR__.'/../Access/helpers.php';

/*
 * 0.40.1 (Neha, 30 Nov): staff screens show names in the language of the
 * person using them, not the hotel's main language.
 */

it('shows room categories in the staff member\'s language on Today', function (): void {
    $this->travelTo('2026-11-30 09:00:00');
    $hotel = Hotel::factory()->create(['currency' => 'XOF', 'timezone' => 'Africa/Abidjan', 'default_locale' => 'fr']);
    roomCategory($hotel, 'SUP', 2, ['name' => ['fr' => 'Supérieure', 'en' => 'Superior']]);
    $owner = staffMember($hotel, SystemRole::Owner);
    $owner->forceFill(['preferred_locale' => 'en'])->save();

    asStaffOf($hotel, $owner)->get(route('hotel.today'))
        ->assertInertia(fn ($page) => $page->where('freeTonight.0.name', 'Superior'));

    $owner->forceFill(['preferred_locale' => 'fr'])->save();
    asStaffOf($hotel, $owner)->get(route('hotel.today'))
        ->assertInertia(fn ($page) => $page->where('freeTonight.0.name', 'Supérieure'));
});

it('labels table booking buttons as actions (Cancel, not Cancelled)', function (): void {
    app()->setLocale('en');

    expect(TableBookingStatus::Cancelled->action())->toBe('Cancel')
        ->and(TableBookingStatus::Cancelled->label())->toBe('Cancelled')
        ->and(TableBookingStatus::NoShow->action())->toBe('Mark no-show');
});
