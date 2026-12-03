<?php

declare(strict_types=1);

use App\Models\User;
use Hwkdo\IntranetAppFuhrpark\Models\Booking;
use Hwkdo\IntranetAppFuhrpark\Models\Handout;
use Hwkdo\IntranetAppFuhrpark\Models\LogbookEntry;
use Hwkdo\IntranetAppFuhrpark\Models\Vehicle;
use Hwkdo\IntranetAppFuhrpark\Models\VehicleCategory;
use Hwkdo\IntranetAppFuhrpark\Models\VehicleReturn;
use Livewire\Volt\Volt;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    Permission::findOrCreate('see-app-fuhrpark', 'web');
});

test('meine buchungen zeigt umbuchen button für aktualisierbare buchungen', function (): void {
    $user = User::factory()->create();
    $user->givePermissionTo('see-app-fuhrpark');
    fuhrparkGrantValidLicense($user);

    $category = VehicleCategory::factory()->create();
    $vehicle = Vehicle::factory()->create(['vehicle_category_id' => $category->id]);

    $booking = Booking::factory()->create([
        'vehicle_id' => $vehicle->id,
        'user_id' => $user->id,
        'driver_id' => $user->id,
        'starts_at' => now()->addDay()->setTime(8, 0),
        'ends_at' => now()->addDay()->setTime(12, 0),
    ]);

    Volt::test('apps.fuhrpark.my-bookings')
        ->actingAs($user)
        ->assertSee('Umbuchen')
        ->call('openReschedule', $booking->id)
        ->assertDispatched('open-booking-reschedule', bookingId: $booking->id);
});

test('zurueckgegebene buchung zeigt kein umbuchen auch fuer super admin', function (): void {
    Role::findOrCreate('Super Admin');
    Permission::findOrCreate('manage-app-fuhrpark', 'web');

    $user = User::factory()->create();
    $user->assignRole('Super Admin');
    $user->givePermissionTo(['see-app-fuhrpark', 'manage-app-fuhrpark']);

    $processor = User::factory()->create();
    $category = VehicleCategory::factory()->create();
    $vehicle = Vehicle::factory()->create(['vehicle_category_id' => $category->id]);

    $booking = Booking::factory()->create([
        'vehicle_id' => $vehicle->id,
        'user_id' => $user->id,
        'driver_id' => $user->id,
        'starts_at' => now()->subHours(3),
        'ends_at' => now()->subHour(),
        'km_start' => 1000,
        'km_end' => 1180,
    ]);

    $handout = Handout::query()->create([
        'booking_id' => $booking->id,
        'driver_id' => $user->id,
        'processed_by_user_id' => $processor->id,
        'signature_data' => ['data' => 'signed'],
    ]);

    VehicleReturn::query()->create([
        'handout_id' => $handout->id,
        'driver_id' => $user->id,
        'processed_by_user_id' => $processor->id,
        'km_end' => 1180,
        'checklist' => [],
        'has_damage' => false,
    ]);

    Volt::test('apps.fuhrpark.my-bookings')
        ->actingAs($user)
        ->assertSee('Fahrtenbuch erfassen')
        ->assertDontSee('Umbuchen');
});

test('fahrtenbuch ansicht zeigt den zweck der fahrt', function (): void {
    $user = User::factory()->create();
    $user->givePermissionTo('see-app-fuhrpark');

    $category = VehicleCategory::factory()->create();
    $vehicle = Vehicle::factory()->create(['vehicle_category_id' => $category->id]);

    $booking = Booking::factory()->create([
        'vehicle_id' => $vehicle->id,
        'user_id' => $user->id,
        'driver_id' => $user->id,
        'description' => 'Kundentermin Düsseldorf',
        'starts_at' => now()->subHours(3),
        'ends_at' => now()->subHour(),
    ]);

    LogbookEntry::query()->create([
        'booking_id' => $booking->id,
        'user_id' => $user->id,
        'route' => 'Dortmund - Düsseldorf',
        'km_commute' => 0,
        'km_project' => 40,
        'fueled' => false,
        'cleaned' => false,
    ]);

    Volt::test('apps.fuhrpark.my-bookings')
        ->actingAs($user)
        ->call('openViewLogbook', $booking->id)
        ->assertSeeInOrder(['Fahrtenbucheintrag', 'Zweck', 'Kundentermin Düsseldorf']);
});

test('fahrtenbuch dialog zeigt anfangsstand endstand und gefahrene kilometer', function (): void {
    $user = User::factory()->create();
    $user->givePermissionTo('see-app-fuhrpark');

    $category = VehicleCategory::factory()->create();
    $vehicle = Vehicle::factory()->create(['vehicle_category_id' => $category->id]);

    $booking = Booking::factory()->create([
        'vehicle_id' => $vehicle->id,
        'user_id' => $user->id,
        'driver_id' => $user->id,
        'starts_at' => now()->subHours(3),
        'ends_at' => now()->subHour(),
        'km_start' => 1000,
        'km_end' => 1180,
    ]);

    Volt::test('apps.fuhrpark.my-bookings')
        ->actingAs($user)
        ->assertDontSee('Umbuchen')
        ->call('openLogbook', $booking->id)
        ->assertSee('KM Anfang')
        ->assertSee('1.000')
        ->assertSee('1.180')
        ->assertSee('KM gefahren')
        ->assertSee('180');
});
