<?php

declare(strict_types=1);

use App\Models\Standort;
use App\Models\User;
use Hwkdo\IntranetAppFuhrpark\Mcp\Servers\FuhrparkServer;
use Hwkdo\IntranetAppFuhrpark\Mcp\Tools\BuchungErstellenTool;
use Hwkdo\IntranetAppFuhrpark\Mcp\Tools\BuchungOptionenAuflistenTool;
use Hwkdo\IntranetAppFuhrpark\Mcp\Tools\BuchungUmbuchenPruefenTool;
use Hwkdo\IntranetAppFuhrpark\Models\Booking;
use Hwkdo\IntranetAppFuhrpark\Models\Vehicle;
use Hwkdo\IntranetAppFuhrpark\Models\VehicleCategory;
use Illuminate\Support\Carbon;
use Illuminate\Testing\Fluent\AssertableJson;
use Spatie\Permission\Models\Permission;

beforeEach(function (): void {
    Permission::findOrCreate('see-app-fuhrpark', 'web');
});

/**
 * @return array{standort: Standort, golf: VehicleCategory, mercedes: VehicleCategory, ebike: VehicleCategory, start: Carbon, end: Carbon}
 */
function fuhrparkMcpLicenseFleet(): array
{
    $standort = Standort::query()->create(['name' => 'MCP-Lizenz-Standort']);
    fuhrparkMarkVehicleStandort($standort);

    $golf = VehicleCategory::factory()->create([
        'name' => 'VW Golf',
        'requires_license' => true,
        'is_electric' => false,
    ]);
    $mercedes = VehicleCategory::factory()->create([
        'name' => 'Mercedes EQA',
        'requires_license' => true,
        'is_electric' => true,
        'electric_range_avg_km' => 400,
    ]);
    $ebike = VehicleCategory::factory()->create([
        'name' => 'E-Bike',
        'requires_license' => false,
        'is_electric' => false,
    ]);

    foreach ([$golf, $mercedes, $ebike] as $category) {
        Vehicle::factory()->create([
            'vehicle_category_id' => $category->id,
            'standort_id' => $standort->id,
        ]);
    }

    $start = now()->addDays(4)->setTime(15, 0);

    return [
        'standort' => $standort,
        'golf' => $golf,
        'mercedes' => $mercedes,
        'ebike' => $ebike,
        'start' => $start,
        'end' => $start->copy()->setTime(18, 0),
    ];
}

test('optionen ohne fuehrerschein bieten nur kategorien ohne fuehrerscheinpflicht an', function (): void {
    $user = User::factory()->create();
    $user->givePermissionTo('see-app-fuhrpark');
    $fleet = fuhrparkMcpLicenseFleet();

    $response = FuhrparkServer::actingAs($user)->tool(BuchungOptionenAuflistenTool::class, [
        'starts_at' => $fleet['start']->toIso8601String(),
        'ends_at' => $fleet['end']->toIso8601String(),
        'standort_id' => $fleet['standort']->id,
    ]);

    $response->assertOk()->assertStructuredContent(function (AssertableJson $json): void {
        $json->where('fuehrerschein_gueltig', false)
            ->where('available_count', 1)
            ->has('buchbare_kategorien', 1)
            ->where('buchbare_kategorien.0.name', 'E-Bike')
            ->where('buchbare_kategorien.0.driver_can_book', true)
            ->where('buchbare_kategorien.0.requires_license', false)
            ->has('nicht_buchbar_wegen_fuehrerschein', 2)
            ->where('nicht_buchbar_wegen_fuehrerschein.0.name', 'Mercedes EQA')
            ->where('nicht_buchbar_wegen_fuehrerschein.1.name', 'VW Golf')
            ->where('hinweis_fuehrerschein', fn (string $hint): bool => str_contains($hint, 'ohne Führerscheinpflicht'))
            ->etc();
    });
});

test('optionen mit fuehrerschein listen fuehrerscheinpflichtige kategorien als buchbar', function (): void {
    $user = User::factory()->create();
    $user->givePermissionTo('see-app-fuhrpark');
    fuhrparkGrantValidLicense($user);
    $fleet = fuhrparkMcpLicenseFleet();

    $response = FuhrparkServer::actingAs($user)->tool(BuchungOptionenAuflistenTool::class, [
        'starts_at' => $fleet['start']->toIso8601String(),
        'ends_at' => $fleet['end']->toIso8601String(),
        'standort_id' => $fleet['standort']->id,
    ]);

    $response->assertOk()->assertStructuredContent(function (AssertableJson $json): void {
        $json->where('fuehrerschein_gueltig', true)
            ->has('buchbare_kategorien', 3)
            ->where('nicht_buchbar_wegen_fuehrerschein', [])
            ->etc();
    });
});

test('buchung erstellen ohne fuehrerschein bietet keine fuehrerscheinpflichtige alternative', function (): void {
    $user = User::factory()->create();
    $user->givePermissionTo('see-app-fuhrpark');
    $fleet = fuhrparkMcpLicenseFleet();

    $response = FuhrparkServer::actingAs($user)->tool(BuchungErstellenTool::class, [
        'starts_at' => $fleet['start']->toIso8601String(),
        'ends_at' => $fleet['end']->toIso8601String(),
        'description' => 'Server warten in Soest',
        'vehicle_category_id' => $fleet['golf']->id,
        'standort_id' => $fleet['standort']->id,
        'sync_to_calendar' => true,
    ]);

    $response->assertOk()->assertStructuredContent(function (AssertableJson $json): void {
        $json->where('success', false)
            ->where('reason', 'fehlender_fuehrerschein')
            ->where('fuehrerschein_gueltig', false)
            ->has('buchbare_verfuegbare_kategorien', 1)
            ->where('buchbare_verfuegbare_kategorien.0.name', 'E-Bike')
            ->has('available_categories', 1)
            ->where('available_categories.0.name', 'E-Bike')
            ->etc();
    });

    expect(Booking::query()->count())->toBe(0);
});

test('ausgebuchte kategorie ohne fuehrerscheinpflicht schlaegt keine fuehrerscheinpflichtige alternative vor', function (): void {
    $user = User::factory()->create();
    $user->givePermissionTo('see-app-fuhrpark');
    $fleet = fuhrparkMcpLicenseFleet();
    $ebikeVehicle = Vehicle::query()->where('vehicle_category_id', $fleet['ebike']->id)->firstOrFail();
    $other = User::factory()->create();

    Booking::factory()->create([
        'vehicle_id' => $ebikeVehicle->id,
        'user_id' => $other->id,
        'driver_id' => $other->id,
        'starts_at' => $fleet['start'],
        'ends_at' => $fleet['end'],
    ]);

    $response = FuhrparkServer::actingAs($user)->tool(BuchungErstellenTool::class, [
        'starts_at' => $fleet['start']->toIso8601String(),
        'ends_at' => $fleet['end']->toIso8601String(),
        'description' => 'Server warten in Soest',
        'vehicle_category_id' => $fleet['ebike']->id,
        'standort_id' => $fleet['standort']->id,
        'sync_to_calendar' => true,
    ]);

    $response->assertOk()->assertStructuredContent(function (AssertableJson $json): void {
        $json->where('success', false)
            ->where('available_categories', [])
            ->where('buchbare_verfuegbare_kategorien', [])
            ->has('nicht_buchbar_wegen_fuehrerschein', 2)
            ->etc();
    });

    expect(Booking::query()->where('driver_id', $user->id)->count())->toBe(0);
});

test('umbuchen pruefen blendet fuehrerscheinpflichtige kategorien ohne fuehrerschein aus', function (): void {
    $user = User::factory()->create();
    $user->givePermissionTo('see-app-fuhrpark');
    $fleet = fuhrparkMcpLicenseFleet();
    $ebikeVehicle = Vehicle::query()->where('vehicle_category_id', $fleet['ebike']->id)->firstOrFail();

    $booking = Booking::factory()->create([
        'vehicle_id' => $ebikeVehicle->id,
        'user_id' => $user->id,
        'driver_id' => $user->id,
        'starts_at' => $fleet['start'],
        'ends_at' => $fleet['end'],
    ]);

    $newStart = $fleet['start']->copy()->addDay();
    $newEnd = $fleet['end']->copy()->addDay();

    $response = FuhrparkServer::actingAs($user)->tool(BuchungUmbuchenPruefenTool::class, [
        'booking_id' => $booking->id,
        'starts_at' => $newStart->toIso8601String(),
        'ends_at' => $newEnd->toIso8601String(),
    ]);

    $response->assertOk()->assertStructuredContent(function (AssertableJson $json): void {
        $json->where('availability.fuehrerschein_gueltig', false)
            ->where('availability.same_category_available', true)
            ->where('availability.other_categories', [])
            ->has('availability.nicht_buchbar_wegen_fuehrerschein', 2)
            ->etc();
    });
});
