<?php

declare(strict_types=1);

namespace Hwkdo\IntranetAppFuhrpark\Mcp\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Hwkdo\IntranetAppFuhrpark\Data\AvailabilityResult;
use Hwkdo\IntranetAppFuhrpark\Models\Booking;
use Hwkdo\IntranetAppFuhrpark\Models\Vehicle;
use Hwkdo\IntranetAppFuhrpark\Models\VehicleCategory;
use Hwkdo\IntranetAppFuhrpark\Services\BookingAvailabilityService;
use Hwkdo\IntranetAppFuhrpark\Services\DriverLicenseService;
use Illuminate\Validation\ValidationException;

class McpRescheduleSupport
{
    /**
     * @return array{0: CarbonInterface, 1: CarbonInterface}
     */
    public static function parsePeriod(string $startsAt, string $endsAt): array
    {
        $start = Carbon::parse($startsAt);
        $end = Carbon::parse($endsAt);

        if ($end->lte($start)) {
            throw ValidationException::withMessages([
                'ends_at' => ['Das Ende muss nach dem Beginn liegen.'],
            ]);
        }

        return [$start, $end];
    }

    public static function findAlternatives(Booking $booking, CarbonInterface $start, CarbonInterface $end): AvailabilityResult
    {
        $booking->loadMissing('vehicle.category');

        return app(BookingAvailabilityService::class)->findAlternatives($booking, $start, $end);
    }

    /**
     * @return array<string, mixed>
     */
    public static function formatAvailability(AvailabilityResult $result, Booking $booking, bool $canSelectVehicle): array
    {
        $booking->loadMissing(['driver', 'vehicle.category']);

        $licenseService = app(DriverLicenseService::class);
        $driver = $booking->driver;
        $licenseValid = $driver !== null && $licenseService->isValid($driver);

        $canBook = function (VehicleCategory $category) use ($driver, $licenseService): bool {
            if ($driver === null) {
                return true;
            }

            return $licenseService->canBook($driver, $category->id);
        };

        $currentCategory = $booking->vehicle->category;
        $sameCategoryAllowed = $currentCategory !== null && $canBook($currentCategory);

        $sameCategory = $sameCategoryAllowed
            ? $result->sameCategory
                ->map(fn (Vehicle $vehicle): array => self::formatVehicle($vehicle, $booking))
                ->values()
                ->all()
            : [];

        $blocked = [];

        if (! $sameCategoryAllowed && $currentCategory !== null && $result->hasSameCategoryAlternatives()) {
            $blocked[] = [
                'vehicle_category_id' => $currentCategory->id,
                'name' => $currentCategory->name,
                'requires_license' => (bool) $currentCategory->requires_license,
            ];
        }

        $otherCategories = [];

        foreach ($result->otherCategories as $group) {
            if (! $canBook($group->category)) {
                $blocked[] = [
                    'vehicle_category_id' => $group->category->id,
                    'name' => $group->category->name,
                    'requires_license' => (bool) $group->category->requires_license,
                ];

                continue;
            }

            $otherCategories[] = [
                'vehicle_category_id' => $group->category->id,
                'name' => $group->category->name,
                'requires_license' => (bool) $group->category->requires_license,
                'driver_can_book' => true,
                'available_vehicles_count' => $group->vehicles->count(),
                'vehicles' => $canSelectVehicle
                    ? $group->vehicles->map(fn (Vehicle $vehicle): array => self::formatVehicle($vehicle))->values()->all()
                    : [],
            ];
        }

        $sameAvailable = $sameCategoryAllowed && $result->hasSameCategoryAlternatives();
        $otherAvailable = $otherCategories !== [];

        $hinweis = $licenseValid || $driver === null
            ? 'Nur Kategorien aus same_category_vehicles oder other_categories anbieten. nicht_buchbar_wegen_fuehrerschein niemals vorschlagen.'
            : 'Der Fahrer hat keinen gültigen Führerschein. Nur Kategorien ohne Führerscheinpflicht aus same_category_vehicles oder other_categories anbieten. nicht_buchbar_wegen_fuehrerschein niemals vorschlagen, auch wenn sie frei sind.';

        return [
            'none_available' => ! $sameAvailable && ! $otherAvailable,
            'can_select_vehicle' => $canSelectVehicle,
            'same_category_available' => $sameAvailable,
            'other_categories_available' => $otherAvailable,
            'current_vehicle_category_id' => $booking->vehicle->vehicle_category_id,
            'default_vehicle_category_id' => $sameAvailable ? $booking->vehicle->vehicle_category_id : null,
            'same_category_vehicles' => $sameCategory,
            'other_categories' => $otherCategories,
            'fuehrerschein_gueltig' => $driver === null || $licenseValid,
            'nicht_buchbar_wegen_fuehrerschein' => $blocked,
            'hinweis_fuehrerschein' => $hinweis,
        ];
    }

    public static function isVehicleAllowed(AvailabilityResult $result, int $vehicleId): bool
    {
        if ($result->sameCategory->contains('id', $vehicleId)) {
            return true;
        }

        foreach ($result->otherCategories as $group) {
            if ($group->vehicles->contains('id', $vehicleId)) {
                return true;
            }
        }

        return false;
    }

    public static function isCategoryAllowed(AvailabilityResult $result, Booking $booking, int $categoryId): bool
    {
        if ($result->hasSameCategoryAlternatives() && $booking->vehicle->vehicle_category_id === $categoryId) {
            return true;
        }

        foreach ($result->otherCategories as $group) {
            if ($group->category->id === $categoryId) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, mixed>
     */
    public static function formatVehicle(Vehicle $vehicle, ?Booking $booking = null): array
    {
        return [
            'id' => $vehicle->id,
            'license_plate' => $vehicle->license_plate,
            'manufacturer' => $vehicle->manufacturer,
            'model' => $vehicle->model,
            'vehicle_category_id' => $vehicle->vehicle_category_id,
            'is_current_vehicle' => $booking !== null && (int) $vehicle->id === (int) $booking->vehicle_id,
        ];
    }
}
