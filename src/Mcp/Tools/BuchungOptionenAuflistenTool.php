<?php

declare(strict_types=1);

namespace Hwkdo\IntranetAppFuhrpark\Mcp\Tools;

use Carbon\Carbon;
use Hwkdo\IntranetAppFuhrpark\Mcp\Support\McpBookingCategoryOptions;
use Hwkdo\IntranetAppFuhrpark\Support\FuhrparkModels;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Gate;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[IsOpenWorld]
class BuchungOptionenAuflistenTool extends Tool
{
    protected string $name = 'buchung_optionen_auflisten';

    protected string $description = 'Listet Fahrzeugstandorte und Kategorien für einen Buchungszeitraum auf. Vor buchung_erstellen verwenden. Dem Nutzer nur buchbare_kategorien mit is_available true anbieten. nicht_buchbar_wegen_fuehrerschein niemals vorschlagen — auch wenn is_available true ist. Ohne gültigen Führerschein sind das nur Kategorien ohne Führerscheinpflicht.';

    public function handle(Request $request): Response|ResponseFactory
    {
        $user = $request->user();
        if ($user === null) {
            return Response::error('Nicht authentifiziert.');
        }

        Gate::forUser($user)->authorize('see-app-fuhrpark');

        $validated = $request->validate([
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'standort_id' => ['nullable', 'integer'],
            'driver_id' => ['nullable', 'integer'],
            'electric_route_km' => ['nullable', 'integer', 'min:1'],
        ], [
            'starts_at.required' => 'starts_at ist erforderlich (ISO 8601, z. B. 2026-07-15T08:00:00).',
            'ends_at.after' => 'ends_at muss nach starts_at liegen.',
        ]);

        $startsAt = Carbon::parse($validated['starts_at']);
        $endsAt = Carbon::parse($validated['ends_at']);
        $electricRouteKm = isset($validated['electric_route_km']) ? (int) $validated['electric_route_km'] : null;

        $standorte = FuhrparkModels::vehicleStandorte()
            ->map(fn ($standort): array => [
                'id' => (int) $standort->id,
                'name' => (string) $standort->name,
                'is_default_for_user' => FuhrparkModels::vehicleStandortIdFor($user->standort_id ?? null) === (int) $standort->id,
            ])
            ->values()
            ->all();

        $standortId = isset($validated['standort_id'])
            ? (int) $validated['standort_id']
            : FuhrparkModels::vehicleStandortIdFor($user->standort_id ?? null);

        $driver = $this->resolveDriver($user, isset($validated['driver_id']) ? (int) $validated['driver_id'] : null);
        if ($driver instanceof Response) {
            return $driver;
        }

        $presented = app(McpBookingCategoryOptions::class)->present(
            $driver,
            $startsAt,
            $endsAt,
            $standortId,
            $electricRouteKm,
        );

        $hasElectricCategory = collect($presented['kategorien'])->contains(
            fn (array $category): bool => $category['is_electric'] === true,
        );

        return Response::structured([
            'starts_at' => $startsAt->toIso8601String(),
            'ends_at' => $endsAt->toIso8601String(),
            'standort_id' => $standortId,
            'driver_id' => (int) $driver->getAuthIdentifier(),
            'standorte' => $standorte,
            'kategorien' => $presented['kategorien'],
            'buchbare_kategorien' => $presented['buchbare_kategorien'],
            'nicht_buchbar_wegen_fuehrerschein' => $presented['nicht_buchbar_wegen_fuehrerschein'],
            'fuehrerschein_gueltig' => $presented['fuehrerschein_gueltig'],
            'hinweis_fuehrerschein' => $presented['hinweis_fuehrerschein'],
            'available_count' => collect($presented['buchbare_kategorien'])->where('is_available', true)->count(),
            'hinweis_e_strecke' => $hasElectricCategory && $electricRouteKm === null
                ? 'electric_route_km fehlt. Wenn der Nutzer die Fahrstrecke schon in km genannt hat, diesen Aufruf und buchung_erstellen mit diesem Wert wiederholen. Nicht nach der elektrischen Reichweite fragen. fahrzeug_reichweite_km ist die typische Reichweite der Kategorie.'
                : null,
        ]);
    }

    private function resolveDriver(Authenticatable $user, ?int $driverId): Authenticatable|Response
    {
        if ($driverId === null || $driverId === (int) $user->getAuthIdentifier()) {
            return $user;
        }

        $driver = FuhrparkModels::userQuery()->find($driverId);

        if (! $driver instanceof Authenticatable) {
            return Response::error('Fahrer nicht gefunden. Nutze benutzer_suchen für eine gültige driver_id.');
        }

        return $driver;
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'starts_at' => $schema->string()
                ->description('Gewünschter Buchungsbeginn (ISO 8601).')
                ->required(),
            'ends_at' => $schema->string()
                ->description('Gewünschtes Buchungsende (ISO 8601).')
                ->required(),
            'standort_id' => $schema->integer()
                ->description('Optional: Fahrzeugstandort. Ohne Angabe wird der Nutzer-Standardstandort verwendet.')
                ->nullable(),
            'driver_id' => $schema->integer()
                ->description('Optional: Fahrer, dessen Führerschein gilt. Standard: angemeldeter Nutzer. Für andere Personen benutzer_suchen.')
                ->nullable(),
            'electric_route_km' => $schema->integer()
                ->description('Vom Nutzer genannte Fahrstrecke in km (z. B. «ungefähr 100 km» → 100). Beeinflusst die Verfügbarkeit von E-Fahrzeugen. Das ist nicht die Reichweite des Autos. Weglassen nur, wenn der Nutzer keine Kilometer genannt hat.')
                ->nullable(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'starts_at' => $schema->string()->required(),
            'ends_at' => $schema->string()->required(),
            'standort_id' => $schema->integer()->nullable(),
            'driver_id' => $schema->integer()->nullable(),
            'standorte' => $schema->array()->required(),
            'kategorien' => $schema->array()->required(),
            'buchbare_kategorien' => $schema->array()->required(),
            'nicht_buchbar_wegen_fuehrerschein' => $schema->array()->required(),
            'fuehrerschein_gueltig' => $schema->boolean()->required(),
            'hinweis_fuehrerschein' => $schema->string()->required(),
            'available_count' => $schema->integer()->required(),
            'hinweis_e_strecke' => $schema->string()->nullable(),
        ];
    }
}
