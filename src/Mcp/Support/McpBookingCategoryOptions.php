<?php

declare(strict_types=1);

namespace Hwkdo\IntranetAppFuhrpark\Mcp\Support;

use Carbon\CarbonInterface;
use Hwkdo\IntranetAppFuhrpark\Services\DriverLicenseService;
use Hwkdo\IntranetAppFuhrpark\Services\VehicleAvailabilityService;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class McpBookingCategoryOptions
{
    public function __construct(
        private readonly VehicleAvailabilityService $availabilityService,
        private readonly DriverLicenseService $driverLicenseService,
    ) {}

    /**
     * @param  array<int>  $excludeBookingIds
     * @return array{
     *     fuehrerschein_gueltig: bool,
     *     kategorien: list<array<string, mixed>>,
     *     buchbare_kategorien: list<array<string, mixed>>,
     *     nicht_buchbar_wegen_fuehrerschein: list<array<string, mixed>>,
     *     hinweis_fuehrerschein: string
     * }
     */
    public function present(
        Authenticatable|Model $driver,
        CarbonInterface $startsAt,
        CarbonInterface $endsAt,
        ?int $standortId,
        ?int $electricRouteKm = null,
        array $excludeBookingIds = [],
    ): array {
        $licenseValid = $this->driverLicenseService->isValid($driver);

        /** @var Collection<int, array<string, mixed>> $kategorien */
        $kategorien = collect();

        if ($standortId !== null) {
            $kategorien = $this->availabilityService
                ->categoryBookingOptions(
                    $startsAt,
                    $endsAt,
                    $standortId,
                    $excludeBookingIds,
                    $electricRouteKm,
                )
                ->map(function ($option) use ($driver): array {
                    $canBook = $this->driverLicenseService->canBook($driver, $option->category->id);

                    return [
                        'vehicle_category_id' => $option->category->id,
                        'name' => $option->category->name,
                        'is_available' => $option->isAvailable,
                        'label' => $option->label(),
                        'is_electric' => (bool) $option->category->is_electric,
                        'requires_license' => (bool) $option->category->requires_license,
                        'driver_can_book' => $canBook,
                        'fahrzeug_reichweite_km' => $option->category->is_electric
                            ? $option->category->averageElectricRangeKm()
                            : null,
                    ];
                })
                ->values();
        }

        return [
            'fuehrerschein_gueltig' => $licenseValid,
            'kategorien' => $kategorien->all(),
            'buchbare_kategorien' => $kategorien->where('driver_can_book', true)->values()->all(),
            'nicht_buchbar_wegen_fuehrerschein' => $kategorien->where('driver_can_book', false)->values()->all(),
            'hinweis_fuehrerschein' => $this->hint($licenseValid),
        ];
    }

    /**
     * Freie Kategorien, die der Fahrer buchen darf.
     *
     * @param  list<array<string, mixed>>  $buchbareKategorien
     * @return list<array<string, mixed>>
     */
    public function offerable(array $buchbareKategorien): array
    {
        return array_values(array_filter(
            $buchbareKategorien,
            fn (array $category): bool => ($category['is_available'] ?? false) === true,
        ));
    }

    public function hint(bool $licenseValid): string
    {
        if ($licenseValid) {
            return 'Dem Nutzer nur Kategorien anbieten, die in buchbare_kategorien stehen und is_available true haben. nicht_buchbar_wegen_fuehrerschein niemals vorschlagen.';
        }

        return 'Der Fahrer hat keinen gültigen Führerschein. Als Alternative ausschließlich Kategorien ohne Führerscheinpflicht anbieten: buchbare_kategorien mit is_available true. Einträge aus nicht_buchbar_wegen_fuehrerschein niemals vorschlagen, auch wenn sie frei oder elektrisch sind. Frühere Kategorie-Listen ignorieren.';
    }
}
