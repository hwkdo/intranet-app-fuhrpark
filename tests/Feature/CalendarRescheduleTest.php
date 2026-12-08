<?php

declare(strict_types=1);

use App\Models\Standort;
use App\Models\User;
use Hwkdo\IntranetAppFuhrpark\Livewire\BookingReschedule;
use Hwkdo\IntranetAppFuhrpark\Livewire\Calendar;
use Hwkdo\IntranetAppFuhrpark\Models\Booking;
use Hwkdo\IntranetAppFuhrpark\Models\Vehicle;
use Hwkdo\IntranetAppFuhrpark\Models\VehicleCategory;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

function fuhrparkCalendarStandort(): Standort
{
    $standort = Standort::query()->create(['name' => 'Kalender-Standort']);

    fuhrparkMarkVehicleStandort($standort);

    return $standort;
}

function fuhrparkCalendarVehicle(?VehicleCategory $category = null, ?Standort $standort = null, array $attributes = []): Vehicle
{
    $category ??= VehicleCategory::factory()->create();
    $standort ??= fuhrparkCalendarStandort();

    return Vehicle::factory()->create(array_merge([
        'vehicle_category_id' => $category->id,
        'standort_id' => $standort->id,
    ], $attributes));
}

function fuhrparkCalendarAdmin(): User
{
    Permission::findOrCreate('manage-app-fuhrpark', 'web');
    $admin = User::factory()->create();
    $admin->givePermissionTo('manage-app-fuhrpark');

    return $admin;
}

test('calendar reschedule assigns best vehicle automatically for normal users in same category', function (): void {
    $user = User::factory()->create();
    $category = VehicleCategory::factory()->create();
    $standort = fuhrparkCalendarStandort();
    $vehicleA = fuhrparkCalendarVehicle($category, $standort, ['initial_km' => 50_000]);
    $vehicleB = fuhrparkCalendarVehicle($category, $standort, ['initial_km' => 10_000]);

    $start = now()->addDays(2)->setTime(8, 0);
    $end = $start->copy()->addHours(4);

    $booking = Booking::factory()->create([
        'vehicle_id' => $vehicleA->id,
        'user_id' => $user->id,
        'driver_id' => $user->id,
        'starts_at' => $start,
        'ends_at' => $end,
    ]);

    $afternoonStart = $start->copy()->setTime(14, 0);
    $afternoonEnd = $afternoonStart->copy()->addHours(4);

    Livewire::actingAs($user)
        ->test(BookingReschedule::class)
        ->call('open', $booking->id)
        ->set('rescheduleStartDate', $afternoonStart->format('Y-m-d'))
        ->set('rescheduleEndDate', $afternoonEnd->format('Y-m-d'))
        ->set('rescheduleStartTime', $afternoonStart->format('H:i'))
        ->set('rescheduleEndTime', $afternoonEnd->format('H:i'))
        ->call('checkRescheduleAvailability')
        ->assertSet('rescheduleChecked', true)
        ->assertSet('rescheduleCategoryId', $category->id)
        ->assertSet('rescheduleVehicleId', null)
        ->assertSee('automatisch das beste Fahrzeug zugewiesen')
        ->assertDontSee('Freie Fahrzeuge in Ihrer Kategorie')
        ->call('confirmReschedule')
        ->assertSet('showModal', false);

    $booking->refresh();

    expect($booking->vehicle_id)->toBe($vehicleB->id)
        ->and($booking->starts_at->eq($afternoonStart))->toBeTrue()
        ->and($booking->ends_at->eq($afternoonEnd))->toBeTrue();
});

test('calendar reschedule allows admins to select a specific vehicle in same category', function (): void {
    $admin = fuhrparkCalendarAdmin();
    $category = VehicleCategory::factory()->create();
    $standort = fuhrparkCalendarStandort();
    $vehicleA = fuhrparkCalendarVehicle($category, $standort);
    $vehicleB = fuhrparkCalendarVehicle($category, $standort);

    $start = now()->addDays(2)->setTime(8, 0);
    $end = $start->copy()->addHours(4);

    $booking = Booking::factory()->create([
        'vehicle_id' => $vehicleA->id,
        'user_id' => $admin->id,
        'driver_id' => $admin->id,
        'starts_at' => $start,
        'ends_at' => $end,
    ]);

    $afternoonStart = $start->copy()->setTime(14, 0);
    $afternoonEnd = $afternoonStart->copy()->addHours(4);

    Livewire::actingAs($admin)
        ->test(BookingReschedule::class)
        ->call('open', $booking->id)
        ->set('reschedulePreferSameVehicle', false)
        ->set('rescheduleStartDate', $afternoonStart->format('Y-m-d'))
        ->set('rescheduleEndDate', $afternoonEnd->format('Y-m-d'))
        ->set('rescheduleStartTime', $afternoonStart->format('H:i'))
        ->set('rescheduleEndTime', $afternoonEnd->format('H:i'))
        ->call('checkRescheduleAvailability')
        ->assertSet('rescheduleChecked', true)
        ->assertSet('rescheduleVehicleId', null)
        ->assertSee('Freie Fahrzeuge in Ihrer Kategorie')
        ->assertSee($vehicleA->license_plate)
        ->assertSee($vehicleB->license_plate)
        ->call('selectRescheduleVehicle', $vehicleB->id)
        ->assertSet('rescheduleVehicleId', $vehicleB->id)
        ->call('confirmReschedule')
        ->assertSet('showModal', false);

    $booking->refresh();

    expect($booking->vehicle_id)->toBe($vehicleB->id)
        ->and($booking->starts_at->eq($afternoonStart))->toBeTrue()
        ->and($booking->ends_at->eq($afternoonEnd))->toBeTrue();
});

test('calendar reschedule shows other categories for admins even when same category has vehicles', function (): void {
    $admin = fuhrparkCalendarAdmin();
    $categoryA = VehicleCategory::factory()->create(['name' => 'Kleinwagen']);
    $categoryB = VehicleCategory::factory()->create(['name' => 'Kombi']);
    $standort = fuhrparkCalendarStandort();
    $vehicleA = fuhrparkCalendarVehicle($categoryA, $standort);
    fuhrparkCalendarVehicle($categoryA, $standort);
    $vehicleB = fuhrparkCalendarVehicle($categoryB, $standort);

    $start = now()->addDays(2)->setTime(8, 0);
    $end = $start->copy()->addHours(4);

    $booking = Booking::factory()->create([
        'vehicle_id' => $vehicleA->id,
        'user_id' => $admin->id,
        'driver_id' => $admin->id,
        'starts_at' => $start,
        'ends_at' => $end,
    ]);

    $afternoonStart = $start->copy()->setTime(14, 0);
    $afternoonEnd = $afternoonStart->copy()->addHours(4);

    Livewire::actingAs($admin)
        ->test(BookingReschedule::class)
        ->call('open', $booking->id)
        ->set('rescheduleStartDate', $afternoonStart->format('Y-m-d'))
        ->set('rescheduleEndDate', $afternoonEnd->format('Y-m-d'))
        ->set('rescheduleStartTime', $afternoonStart->format('H:i'))
        ->set('rescheduleEndTime', $afternoonEnd->format('H:i'))
        ->call('checkRescheduleAvailability')
        ->assertSee('Freie Fahrzeuge in Ihrer Kategorie')
        ->assertSee('Weitere verfügbare Kategorien')
        ->assertSee('Kombi')
        ->call('selectRescheduleOtherCategory', $categoryB->id)
        ->call('selectRescheduleVehicle', $vehicleB->id)
        ->call('confirmReschedule');

    $booking->refresh();

    expect($booking->vehicle_id)->toBe($vehicleB->id)
        ->and($booking->starts_at->eq($afternoonStart))->toBeTrue();
});

test('calendar reschedule preselects current vehicle for admins when prefer same vehicle is enabled', function (): void {
    $admin = fuhrparkCalendarAdmin();
    $vehicle = fuhrparkCalendarVehicle();

    $start = now()->addDays(2)->setTime(8, 0);
    $end = $start->copy()->addHours(4);

    $booking = Booking::factory()->create([
        'vehicle_id' => $vehicle->id,
        'user_id' => $admin->id,
        'driver_id' => $admin->id,
        'starts_at' => $start,
        'ends_at' => $end,
    ]);

    $afternoonStart = $start->copy()->setTime(14, 0);
    $afternoonEnd = $afternoonStart->copy()->addHours(4);

    Livewire::actingAs($admin)
        ->test(BookingReschedule::class)
        ->call('open', $booking->id)
        ->set('rescheduleStartDate', $afternoonStart->format('Y-m-d'))
        ->set('rescheduleEndDate', $afternoonEnd->format('Y-m-d'))
        ->set('rescheduleStartTime', $afternoonStart->format('H:i'))
        ->set('rescheduleEndTime', $afternoonEnd->format('H:i'))
        ->call('checkRescheduleAvailability')
        ->assertSet('rescheduleVehicleId', $vehicle->id)
        ->call('confirmReschedule');

    expect($booking->fresh()->vehicle_id)->toBe($vehicle->id);
});

test('calendar reschedule selects category only for normal users when same category is full', function (): void {
    $user = User::factory()->create();
    $categoryA = VehicleCategory::factory()->create(['name' => 'Kleinwagen']);
    $categoryB = VehicleCategory::factory()->create(['name' => 'Kombi']);
    $standort = fuhrparkCalendarStandort();
    $vehicleA = fuhrparkCalendarVehicle($categoryA, $standort);
    $vehicleB = fuhrparkCalendarVehicle($categoryB, $standort);

    $start = now()->addDays(2)->setTime(8, 0);
    $end = $start->copy()->addHours(4);

    $booking = Booking::factory()->create([
        'vehicle_id' => $vehicleA->id,
        'user_id' => $user->id,
        'driver_id' => $user->id,
        'starts_at' => $start,
        'ends_at' => $end,
    ]);

    Booking::factory()->create([
        'vehicle_id' => $vehicleA->id,
        'starts_at' => $start->copy()->setTime(14, 0),
        'ends_at' => $start->copy()->setTime(18, 0),
    ]);

    $afternoonStart = $start->copy()->setTime(14, 0);
    $afternoonEnd = $afternoonStart->copy()->addHours(4);

    Livewire::actingAs($user)
        ->test(BookingReschedule::class)
        ->call('open', $booking->id)
        ->set('rescheduleStartDate', $afternoonStart->format('Y-m-d'))
        ->set('rescheduleEndDate', $afternoonEnd->format('Y-m-d'))
        ->set('rescheduleStartTime', $afternoonStart->format('H:i'))
        ->set('rescheduleEndTime', $afternoonEnd->format('H:i'))
        ->call('checkRescheduleAvailability')
        ->assertSee('Verfügbare Kategorien')
        ->assertSee('Kombi')
        ->assertDontSee('Freie Fahrzeuge in dieser Kategorie')
        ->call('selectRescheduleOtherCategory', $categoryB->id)
        ->assertSet('showModal', false);

    $booking->refresh();

    expect($booking->vehicle_id)->toBe($vehicleB->id)
        ->and($booking->starts_at->eq($afternoonStart))->toBeTrue();
});

test('calendar reschedule allows admins to select vehicle from other category when same category is full', function (): void {
    $admin = fuhrparkCalendarAdmin();
    $categoryA = VehicleCategory::factory()->create(['name' => 'Kleinwagen']);
    $categoryB = VehicleCategory::factory()->create(['name' => 'Kombi']);
    $standort = fuhrparkCalendarStandort();
    $vehicleA = fuhrparkCalendarVehicle($categoryA, $standort);
    $vehicleB = fuhrparkCalendarVehicle($categoryB, $standort);

    $start = now()->addDays(2)->setTime(8, 0);
    $end = $start->copy()->addHours(4);

    $booking = Booking::factory()->create([
        'vehicle_id' => $vehicleA->id,
        'user_id' => $admin->id,
        'driver_id' => $admin->id,
        'starts_at' => $start,
        'ends_at' => $end,
    ]);

    Booking::factory()->create([
        'vehicle_id' => $vehicleA->id,
        'starts_at' => $start->copy()->setTime(14, 0),
        'ends_at' => $start->copy()->setTime(18, 0),
    ]);

    $afternoonStart = $start->copy()->setTime(14, 0);
    $afternoonEnd = $afternoonStart->copy()->addHours(4);

    Livewire::actingAs($admin)
        ->test(BookingReschedule::class)
        ->call('open', $booking->id)
        ->set('rescheduleStartDate', $afternoonStart->format('Y-m-d'))
        ->set('rescheduleEndDate', $afternoonEnd->format('Y-m-d'))
        ->set('rescheduleStartTime', $afternoonStart->format('H:i'))
        ->set('rescheduleEndTime', $afternoonEnd->format('H:i'))
        ->call('checkRescheduleAvailability')
        ->assertSee('Verfügbare Kategorien')
        ->assertSee('Kombi')
        ->call('selectRescheduleOtherCategory', $categoryB->id)
        ->call('selectRescheduleVehicle', $vehicleB->id)
        ->call('confirmReschedule');

    $booking->refresh();

    expect($booking->vehicle_id)->toBe($vehicleB->id)
        ->and($booking->starts_at->eq($afternoonStart))->toBeTrue();
});

test('calendar reschedule shows message when no vehicle is available', function (): void {
    $user = User::factory()->create();
    $category = VehicleCategory::factory()->create();
    $standort = fuhrparkCalendarStandort();
    $vehicle = fuhrparkCalendarVehicle($category, $standort);

    $start = now()->addDays(2)->setTime(8, 0);
    $end = $start->copy()->addHours(4);

    $booking = Booking::factory()->create([
        'vehicle_id' => $vehicle->id,
        'user_id' => $user->id,
        'driver_id' => $user->id,
        'starts_at' => $start,
        'ends_at' => $end,
    ]);

    Booking::factory()->create([
        'vehicle_id' => $vehicle->id,
        'starts_at' => $start->copy()->setTime(14, 0),
        'ends_at' => $start->copy()->setTime(18, 0),
    ]);

    $afternoonStart = $start->copy()->setTime(14, 0);
    $afternoonEnd = $afternoonStart->copy()->addHours(4);

    Livewire::actingAs($user)
        ->test(BookingReschedule::class)
        ->call('open', $booking->id)
        ->set('rescheduleStartDate', $afternoonStart->format('Y-m-d'))
        ->set('rescheduleEndDate', $afternoonEnd->format('Y-m-d'))
        ->set('rescheduleStartTime', $afternoonStart->format('H:i'))
        ->set('rescheduleEndTime', $afternoonEnd->format('H:i'))
        ->call('checkRescheduleAvailability')
        ->assertSee('Kein freies Fahrzeug in keiner Kategorie');
});

test('calendar detail shows reschedule for a reserved booking', function (): void {
    $user = User::factory()->create();
    $vehicle = fuhrparkCalendarVehicle();
    $start = now()->addDays(2)->setTime(8, 0);

    $booking = Booking::factory()->create([
        'vehicle_id' => $vehicle->id,
        'user_id' => $user->id,
        'driver_id' => $user->id,
        'description' => 'Dienstfahrt Dortmund',
        'starts_at' => $start,
        'ends_at' => $start->copy()->addHours(4),
    ]);

    Livewire::actingAs($user)
        ->test(Calendar::class)
        ->call('openDetailModal', $booking->id)
        ->assertSet('showDetailModal', true)
        ->assertSee('Dienstfahrt Dortmund')
        ->assertSee('Umbuchen');
});

test('calendar shows why a driver with too many no-shows cannot book', function (): void {
    $user = User::factory()->create();
    fuhrparkGrantValidLicense($user);
    $category = VehicleCategory::factory()->create(['requires_license' => true]);
    $standort = fuhrparkCalendarStandort();
    $vehicle = fuhrparkCalendarVehicle($category, $standort);

    foreach (range(1, 3) as $offset) {
        $start = now()->subDays(20 + $offset)->setTime(8, 0);

        Booking::factory()->create([
            'vehicle_id' => $vehicle->id,
            'user_id' => $user->id,
            'driver_id' => $user->id,
            'starts_at' => $start,
            'ends_at' => $start->copy()->addHours(2),
        ]);
    }

    $day = now()->addDay()->format('Y-m-d');

    Livewire::actingAs($user)
        ->test(Calendar::class)
        ->call('openBookModal', $day)
        ->set('bookStandortId', $standort->id)
        ->set('bookCategoryId', $category->id)
        ->set('bookDriverId', $user->id)
        ->set('bookDescription', 'Dienstfahrt')
        ->assertSee('Sie haben zu viele nicht angetretene Buchungen und können deshalb nicht selbst als Fahrer eingetragen werden.')
        ->assertDontSee('Buchen')
        ->call('createBooking')
        ->assertHasErrors('bookDriverId')
        ->assertSet('showBookModal', true);

    expect(Booking::query()->where('description', 'Dienstfahrt')->exists())->toBeFalse();
});
