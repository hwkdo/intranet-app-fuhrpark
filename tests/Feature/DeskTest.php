<?php

declare(strict_types=1);

use App\Models\Standort;
use App\Models\User;
use Carbon\Carbon;
use Hwkdo\IntranetAppFuhrpark\Models\Booking;
use Hwkdo\IntranetAppFuhrpark\Models\Handout;
use Hwkdo\IntranetAppFuhrpark\Models\Vehicle;
use Hwkdo\IntranetAppFuhrpark\Models\VehicleCategory;
use Hwkdo\IntranetAppFuhrpark\Services\BookingStatusResolver;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

function fuhrparkDeskStandort(): Standort
{
    $standort = Standort::query()->create(['name' => 'Test-Standort']);

    fuhrparkMarkVehicleStandort($standort);

    return $standort;
}

function fuhrparkDeskVehicle(): Vehicle
{
    $category = VehicleCategory::factory()->create();
    $standort = fuhrparkDeskStandort();

    return Vehicle::factory()->create([
        'vehicle_category_id' => $category->id,
        'standort_id' => $standort->id,
    ]);
}

function fuhrparkDeskOperator(): User
{
    Permission::findOrCreate('operate-app-fuhrpark-zentrale', 'web');

    $user = User::factory()->create(['active' => true]);
    $user->givePermissionTo('operate-app-fuhrpark-zentrale');

    return $user;
}

test('desk opens return modal without querying user name column', function (): void {
    Carbon::setTestNow(Carbon::today()->setTime(10, 0));

    $driver = User::factory()->create([
        'active' => true,
        'vorname' => 'Rückgabe',
        'nachname' => 'Fahrer',
    ]);
    $processor = User::factory()->create(['active' => true]);
    $vehicle = fuhrparkDeskVehicle();

    $booking = Booking::factory()->create([
        'vehicle_id' => $vehicle->id,
        'driver_id' => $driver->id,
        'starts_at' => now()->setTime(8, 0),
        'ends_at' => now()->setTime(12, 0),
        'km_start' => 1000,
    ]);

    Handout::query()->create([
        'booking_id' => $booking->id,
        'driver_id' => $driver->id,
        'processed_by_user_id' => $processor->id,
    ]);

    Livewire::actingAs(fuhrparkDeskOperator())
        ->test('apps.fuhrpark.desk')
        ->call('openReturn', $booking->id)
        ->assertSet('showReturnModal', true)
        ->assertSee('Rückgabe bestätigen')
        ->assertSeeHtml('md:max-w-5xl')
        ->assertSee('KM Anfang')
        ->assertSee('1.000')
        ->assertSee('Gefahrene Kilometer: 0')
        ->assertDontSee('Fahrer auswählen');
});

test('desk shows predecessor warning when handout is blocked', function (): void {
    Carbon::setTestNow(Carbon::today()->setTime(10, 0));

    $vehicle = fuhrparkDeskVehicle();
    $driver = User::factory()->create(['active' => true, 'vorname' => 'Vorgänger', 'nachname' => 'Fahrer']);
    $processor = User::factory()->create(['active' => true]);

    $predecessor = Booking::factory()->create([
        'vehicle_id' => $vehicle->id,
        'driver_id' => $driver->id,
        'starts_at' => now()->subDays(2),
        'ends_at' => now()->subDays(2)->addHours(4),
        'km_end' => 1000,
    ]);

    Handout::query()->create([
        'booking_id' => $predecessor->id,
        'driver_id' => $driver->id,
        'processed_by_user_id' => $processor->id,
    ]);

    $booking = Booking::factory()->create([
        'vehicle_id' => $vehicle->id,
        'driver_id' => $driver->id,
        'starts_at' => now()->setTime(8, 0),
        'ends_at' => now()->setTime(12, 0),
    ]);

    $predecessorStatus = app(BookingStatusResolver::class)->resolve($predecessor->fresh(['handout.returnRecord', 'logbookEntry']));

    Livewire::actingAs(fuhrparkDeskOperator())
        ->test('apps.fuhrpark.desk')
        ->call('openHandout', $booking->id)
        ->assertSet('showHandoutModal', true)
        ->assertSee('Vorgängerbuchung')
        ->assertSee('noch nicht zurückgegeben')
        ->assertSee($vehicle->license_plate)
        ->assertSee('Vorgänger Fahrer')
        ->assertSee($predecessorStatus->label())
        ->assertDontSee('Ausgabe bestätigen');
});

test('desk shows driven kilometers and rejects an end below the start', function (): void {
    Carbon::setTestNow(Carbon::today()->setTime(10, 0));

    $driver = User::factory()->create(['active' => true]);
    $processor = User::factory()->create(['active' => true]);
    $vehicle = fuhrparkDeskVehicle();

    $booking = Booking::factory()->create([
        'vehicle_id' => $vehicle->id,
        'driver_id' => $driver->id,
        'starts_at' => now()->setTime(8, 0),
        'ends_at' => now()->setTime(12, 0),
        'km_start' => 1000,
    ]);

    Handout::query()->create([
        'booking_id' => $booking->id,
        'driver_id' => $driver->id,
        'processed_by_user_id' => $processor->id,
    ]);

    Livewire::actingAs(fuhrparkDeskOperator())
        ->test('apps.fuhrpark.desk')
        ->call('openReturn', $booking->id)
        ->set('returnKmEnd', 1180)
        ->assertSee('Gefahrene Kilometer: 180')
        ->set('returnKmEnd', 900)
        ->assertSee('nicht negativ')
        ->set('returnSignatureData', 'return-base64-signature')
        ->call('confirmReturn')
        ->assertHasErrors(['returnKmEnd'])
        ->assertSet('showReturnModal', true);

    expect($booking->fresh('handout.returnRecord')->handout?->returnRecord)->toBeNull();
});

test('desk asks for confirmation when more than 200 kilometers were driven', function (): void {
    Carbon::setTestNow(Carbon::today()->setTime(10, 0));

    $driver = User::factory()->create(['active' => true]);
    $processor = User::factory()->create(['active' => true]);
    $vehicle = fuhrparkDeskVehicle();

    $booking = Booking::factory()->create([
        'vehicle_id' => $vehicle->id,
        'driver_id' => $driver->id,
        'starts_at' => now()->setTime(8, 0),
        'ends_at' => now()->setTime(12, 0),
        'km_start' => 1000,
    ]);

    Handout::query()->create([
        'booking_id' => $booking->id,
        'driver_id' => $driver->id,
        'processed_by_user_id' => $processor->id,
    ]);

    Livewire::actingAs(fuhrparkDeskOperator())
        ->test('apps.fuhrpark.desk')
        ->call('openReturn', $booking->id)
        ->set('returnKmEnd', 1300)
        ->assertSee('Mehr als 200 Kilometer')
        ->assertSee('Ja, es wurden 300 Kilometer gefahren.')
        ->set('returnSignatureData', 'return-base64-signature')
        ->call('confirmReturn')
        ->assertHasErrors(['returnKmHighConfirmed'])
        ->set('returnKmHighConfirmed', true)
        ->call('confirmReturn')
        ->assertHasNoErrors()
        ->assertSet('showReturnModal', false);

    expect($booking->fresh()->km_end)->toBe(1300);
});

test('desk confirms return with signature', function (): void {
    Carbon::setTestNow(Carbon::today()->setTime(10, 0));

    $driver = User::factory()->create(['active' => true]);
    $processor = User::factory()->create(['active' => true]);
    $vehicle = fuhrparkDeskVehicle();

    $booking = Booking::factory()->create([
        'vehicle_id' => $vehicle->id,
        'driver_id' => $driver->id,
        'starts_at' => now()->setTime(8, 0),
        'ends_at' => now()->setTime(12, 0),
        'km_start' => 1000,
    ]);

    Handout::query()->create([
        'booking_id' => $booking->id,
        'driver_id' => $driver->id,
        'processed_by_user_id' => $processor->id,
        'signature_data' => ['data' => 'handout-signed'],
    ]);

    Livewire::actingAs(fuhrparkDeskOperator())
        ->test('apps.fuhrpark.desk')
        ->call('openReturn', $booking->id)
        ->set('returnKmEnd', 1050)
        ->set('returnSignatureData', 'return-base64-signature')
        ->call('confirmReturn')
        ->assertHasNoErrors()
        ->assertSet('showReturnModal', false);

    $return = $booking->fresh('handout.returnRecord')->handout?->returnRecord;

    expect($return)->not->toBeNull()
        ->and($return->signature_data)->toBe(['data' => 'return-base64-signature']);
});

test('desk passes selected handout driver to handout service', function (): void {
    Carbon::setTestNow(Carbon::today()->setTime(10, 0));

    $bookingDriver = User::factory()->create(['active' => true, 'vorname' => 'Buchungs', 'nachname' => 'Fahrer']);
    $handoutDriver = User::factory()->create(['active' => true, 'vorname' => 'Ausgabe', 'nachname' => 'Fahrer']);
    $vehicle = fuhrparkDeskVehicle();

    $booking = Booking::factory()->create([
        'vehicle_id' => $vehicle->id,
        'driver_id' => $bookingDriver->id,
        'starts_at' => now()->setTime(8, 0),
        'ends_at' => now()->setTime(12, 0),
    ]);

    Livewire::actingAs(fuhrparkDeskOperator())
        ->test('apps.fuhrpark.desk')
        ->call('openHandout', $booking->id)
        ->assertSet('handoutDriverId', $bookingDriver->id)
        ->set('handoutDriverId', $handoutDriver->id)
        ->assertSet('selectedHandoutDriverName', 'Ausgabe Fahrer')
        ->set('signatureData', 'base64-signature')
        ->call('confirmHandout')
        ->assertHasNoErrors()
        ->assertSet('showHandoutModal', false);

    $handout = Handout::query()->where('booking_id', $booking->id)->first();

    expect($handout)->not->toBeNull()
        ->and($handout->driver_id)->toBe($handoutDriver->id)
        ->and($handout->signature_data)->toBe(['data' => 'base64-signature']);
});

test('desk shows a handed out vehicle in expected returns on the same request', function (): void {
    Carbon::setTestNow(Carbon::today()->setTime(10, 0));

    $driver = User::factory()->create(['active' => true, 'vorname' => 'Sofort', 'nachname' => 'Rückgabe']);
    $vehicle = fuhrparkDeskVehicle();

    $booking = Booking::factory()->create([
        'vehicle_id' => $vehicle->id,
        'driver_id' => $driver->id,
        'starts_at' => now()->setTime(8, 0),
        'ends_at' => now()->setTime(18, 0),
    ]);

    Livewire::actingAs(fuhrparkDeskOperator())
        ->test('apps.fuhrpark.desk')
        ->assertSeeHtml('openHandout('.$booking->id.')')
        ->assertDontSeeHtml('openReturn('.$booking->id.')')
        ->call('openHandout', $booking->id)
        ->set('signatureData', 'base64-signature')
        ->call('confirmHandout')
        ->assertHasNoErrors()
        ->assertSet('showHandoutModal', false)
        ->assertDontSeeHtml('openHandout('.$booking->id.')')
        ->assertSeeHtml('openReturn('.$booking->id.')')
        ->assertSee($vehicle->license_plate);
});

test('desk lists multi-day bookings for handout after the start day', function (): void {
    Carbon::setTestNow(Carbon::today()->setTime(10, 0));

    $driver = User::factory()->create([
        'active' => true,
        'vorname' => 'Mehrtag',
        'nachname' => 'Fahrer',
    ]);
    $vehicle = fuhrparkDeskVehicle();

    Booking::factory()->create([
        'vehicle_id' => $vehicle->id,
        'driver_id' => $driver->id,
        'starts_at' => now()->subDay()->setTime(8, 0),
        'ends_at' => now()->addDay()->setTime(18, 0),
    ]);

    Livewire::actingAs(fuhrparkDeskOperator())
        ->test('apps.fuhrpark.desk')
        ->assertSee($vehicle->license_plate)
        ->assertSee('Mehrtag Fahrer');
});
