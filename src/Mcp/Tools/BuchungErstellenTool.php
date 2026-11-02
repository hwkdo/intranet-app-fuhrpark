<?php

declare(strict_types=1);

namespace Hwkdo\IntranetAppFuhrpark\Mcp\Tools;

use Carbon\Carbon;
use Hwkdo\IntranetAppFuhrpark\Data\BookingStoreData;
use Hwkdo\IntranetAppFuhrpark\Mcp\Support\McpBookingPresenter;
use Hwkdo\IntranetAppFuhrpark\Models\VehicleCategory;
use Hwkdo\IntranetAppFuhrpark\Services\BookingService;
use Hwkdo\IntranetAppFuhrpark\Services\VehicleAvailabilityService;
use Hwkdo\IntranetAppFuhrpark\Support\FuhrparkModels;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;

#[IsOpenWorld]
class BuchungErstellenTool extends Tool
{
    protected string $name = 'buchung_erstellen';

    protected string $description = 'Bucht ein Fahrzeug für einen Zeitraum. Vorher buchung_optionen_auflisten nutzen, um verfügbare Standorte und Kategorien zu ermitteln. Bei Buchung für andere Personen zuerst benutzer_suchen für driver_id. Bei E-Fahrzeugen electric_route_km = die genannte Fahrstrecke in km (z. B. «ca. 100 km» → 100), nicht die Reichweite des Fahrzeugs. Steht die Strecke schon im Chat, sofort übernehmen und nicht erneut fragen. sync_to_calendar nur übergeben, wenn der Nutzer den Outlook-Kalendereintrag ausdrücklich bejaht oder abgelehnt hat. Fehlt der Parameter, wird nicht gebucht; dann den Nutzer fragen und den Aufruf mit true oder false wiederholen.';

    public function handle(Request $request): Response|ResponseFactory
    {
        $user = $request->user();
        if ($user === null) {
            return Response::error('Nicht authentifiziert.');
        }

        Gate::forUser($user)->authorize('fuhrpark.book');

        $validated = $request->validate([
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'description' => ['required', 'string', 'max:255'],
            'vehicle_category_id' => ['required', 'integer', 'exists:intranet_app_fuhrpark_vehicle_categories,id'],
            'standort_id' => ['nullable', 'integer'],
            'driver_id' => ['nullable', 'integer'],
            'is_commute' => ['nullable', 'boolean'],
            'electric_route_km' => ['nullable', 'integer', 'min:1'],
            'sync_to_calendar' => ['nullable', 'boolean'],
        ], [
            'starts_at.required' => 'starts_at ist erforderlich (ISO 8601, z. B. 2026-07-15T08:00:00).',
            'ends_at.after' => 'ends_at muss nach starts_at liegen.',
            'description.required' => 'description (Zweck/Anlass der Fahrt) ist erforderlich.',
            'vehicle_category_id.required' => 'vehicle_category_id ist erforderlich. Nutze buchung_optionen_auflisten für verfügbare Kategorien.',
        ]);

        $startsAt = Carbon::parse($validated['starts_at']);
        $endsAt = Carbon::parse($validated['ends_at']);

        if ($startsAt->isPast()) {
            return Response::error('Der Buchungsbeginn muss in der Zukunft liegen.');
        }

        $standortId = isset($validated['standort_id'])
            ? (int) $validated['standort_id']
            : FuhrparkModels::vehicleStandortIdFor($user->standort_id ?? null);

        if ($standortId === null) {
            return Response::structured([
                'success' => false,
                'message' => 'Kein Fahrzeugstandort ermittelbar. Bitte standort_id angeben oder buchung_optionen_auflisten nutzen.',
                'next_step' => 'buchung_optionen_auflisten',
            ]);
        }

        $validStandortIds = FuhrparkModels::vehicleStandorte()->pluck('id')->map(fn ($id): int => (int) $id);
        if (! $validStandortIds->contains($standortId)) {
            return Response::error('Ungültiger Fahrzeugstandort. Nutze buchung_optionen_auflisten für gültige Standort-IDs.');
        }

        $category = VehicleCategory::query()->findOrFail((int) $validated['vehicle_category_id']);
        $electricRouteKm = isset($validated['electric_route_km']) ? (int) $validated['electric_route_km'] : null;

        if ($category->is_electric && $electricRouteKm === null) {
            return Response::error('Bei E-Fahrzeugen fehlt electric_route_km. Das ist die vom Nutzer genannte Fahrstrecke in km, nicht die Reichweite des Autos. Hat er Kilometer schon genannt (z. B. «ungefähr 100 km»), denselben Aufruf mit diesem Wert wiederholen und nicht nach der Reichweite fragen.');
        }

        $availabilityService = app(VehicleAvailabilityService::class);
        $categoryAvailable = $availabilityService
            ->categoryBookingOptions($startsAt, $endsAt, $standortId, electricRouteKm: $electricRouteKm)
            ->contains(fn ($option): bool => $option->category->id === $category->id && $option->isAvailable);

        if (! $categoryAvailable) {
            $alternatives = $availabilityService
                ->categoryBookingOptions($startsAt, $endsAt, $standortId, electricRouteKm: $electricRouteKm)
                ->filter(fn ($option): bool => $option->isAvailable)
                ->map(fn ($option): array => [
                    'vehicle_category_id' => $option->category->id,
                    'name' => $option->category->name,
                    'is_electric' => (bool) $option->category->is_electric,
                ])
                ->values()
                ->all();

            return Response::structured([
                'success' => false,
                'message' => 'Die gewählte Kategorie ist im Zeitraum ausgebucht.',
                'available_categories' => $alternatives,
                'next_step' => 'buchung_optionen_auflisten',
            ]);
        }

        $syncToCalendar = $this->explicitSyncToCalendar($request);

        if ($syncToCalendar === null) {
            return Response::structured([
                'success' => false,
                'needs_calendar_decision' => true,
                'message' => 'Die Buchung wurde noch nicht erstellt. Der Nutzer hat nicht gesagt, ob ein Outlook-Kalendereintrag angelegt werden soll. Frage ihn jetzt und warte auf die Antwort. buchung_erstellen nicht erneut aufrufen, bevor er geantwortet hat. Danach denselben Aufruf mit sync_to_calendar true (Zusage) oder false (Absage) wiederholen. Nicht raten.',
                'question' => 'Soll ich für diese Buchung einen Eintrag in deinem Outlook-Kalender anlegen?',
                'next_step' => 'nutzer_nach_kalendereintrag_fragen',
            ]);
        }

        $driverId = isset($validated['driver_id'])
            ? (int) $validated['driver_id']
            : (int) $user->getAuthIdentifier();

        try {
            $booking = app(BookingService::class)->create(
                new BookingStoreData(
                    driverId: $driverId,
                    description: $validated['description'],
                    startsAt: $startsAt,
                    endsAt: $endsAt,
                    vehicleCategoryId: $category->id,
                    standortId: $standortId,
                    isCommute: (bool) ($validated['is_commute'] ?? false),
                    electricRouteKm: $electricRouteKm,
                    syncToCalendar: $syncToCalendar,
                ),
                $user,
            );
        } catch (ValidationException $exception) {
            return Response::structured([
                'success' => false,
                'message' => 'Buchung konnte nicht erstellt werden.',
                'errors' => $exception->errors(),
            ]);
        }

        $booking->load(['vehicle.category', 'driver', 'booker', 'handout.returnRecord', 'logbookEntry']);
        $presenter = app(McpBookingPresenter::class);

        return Response::structured([
            'success' => true,
            'message' => 'Buchung erfolgreich erstellt.',
            'buchung' => $presenter->detail($booking, $user),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'starts_at' => $schema->string()
                ->description('Buchungsbeginn als ISO-8601-Datum/Zeit, z. B. 2026-07-15T08:00:00.')
                ->required(),
            'ends_at' => $schema->string()
                ->description('Buchungsende als ISO-8601-Datum/Zeit, z. B. 2026-07-15T12:00:00.')
                ->required(),
            'description' => $schema->string()
                ->description('Zweck oder Anlass der Fahrt (Pflichtfeld).')
                ->required(),
            'vehicle_category_id' => $schema->integer()
                ->description('ID der Fahrzeugkategorie (aus buchung_optionen_auflisten).')
                ->required(),
            'standort_id' => $schema->integer()
                ->description('Optional: ID des Fahrzeugstandorts. Standard: Standort des angemeldeten Nutzers.')
                ->nullable(),
            'driver_id' => $schema->integer()
                ->description('Optional: ID des Fahrers. Standard: angemeldeter Nutzer. Für andere: benutzer_suchen nutzen.')
                ->nullable(),
            'is_commute' => $schema->boolean()
                ->description('Optional: true wenn Arbeits-/Pendelfahrt.')
                ->nullable(),
            'electric_route_km' => $schema->integer()
                ->description('Fahrstrecke der Buchung in km, die der Nutzer genannt hat (z. B. «ungefähr 100 km» → 100). Pflicht bei E-Fahrzeugen. Das ist nicht die Reichweite des Autos. Nicht erneut fragen, wenn die Kilometer schon im Chat stehen.')
                ->nullable(),
            'sync_to_calendar' => $schema->boolean()
                ->description('Nur setzen, wenn der Nutzer den Outlook-Kalendereintrag ausdrücklich genannt hat: true = anlegen, false = ausdrücklich nicht anlegen. Weglassen, wenn es nicht erwähnt wurde — dann wird nicht gebucht und der Nutzer muss gefragt werden.')
                ->nullable(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'success' => $schema->boolean()->required(),
            'message' => $schema->string()->required(),
            'buchung' => $schema->object()->nullable(),
            'errors' => $schema->object()->nullable(),
            'available_categories' => $schema->array()->nullable(),
            'next_step' => $schema->string()->nullable(),
            'needs_calendar_decision' => $schema->boolean()->nullable(),
            'question' => $schema->string()->nullable(),
        ];
    }

    private function explicitSyncToCalendar(Request $request): ?bool
    {
        if (! array_key_exists('sync_to_calendar', $request->all())) {
            return null;
        }

        $value = $request->get('sync_to_calendar');

        if ($value === null || $value === '') {
            return null;
        }

        $decision = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

        return is_bool($decision) ? $decision : null;
    }
}
