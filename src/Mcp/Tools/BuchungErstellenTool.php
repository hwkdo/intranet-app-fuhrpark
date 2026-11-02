<?php

declare(strict_types=1);

namespace Hwkdo\IntranetAppFuhrpark\Mcp\Tools;

use Carbon\Carbon;
use Hwkdo\IntranetAppFuhrpark\Data\BookingStoreData;
use Hwkdo\IntranetAppFuhrpark\Mcp\Support\McpBookingCategoryOptions;
use Hwkdo\IntranetAppFuhrpark\Mcp\Support\McpBookingPresenter;
use Hwkdo\IntranetAppFuhrpark\Models\VehicleCategory;
use Hwkdo\IntranetAppFuhrpark\Services\BookingService;
use Hwkdo\IntranetAppFuhrpark\Services\DriverLicenseService;
use Hwkdo\IntranetAppFuhrpark\Support\FuhrparkModels;
use Illuminate\Contracts\Auth\Authenticatable;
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

    protected string $description = 'Bucht ein Fahrzeug für einen Zeitraum. Vorher buchung_optionen_auflisten nutzen. Nur Kategorien buchen und vorschlagen, die der Fahrer buchen darf (buchbare_kategorien / buchbare_verfuegbare_kategorien). Ohne gültigen Führerschein keine führerscheinpflichtige Kategorie vorschlagen, auch wenn sie frei ist. Bei E-Fahrzeugen electric_route_km = die genannte Fahrstrecke in km (z. B. «ca. 100 km» → 100), nicht die Reichweite des Fahrzeugs. Steht die Strecke schon im Chat, sofort übernehmen und nicht erneut fragen. «Kalender» meint immer den Outlook-Kalender. Hat der Nutzer die Fahrt in den Kalender eintragen lassen — auch früher im Chat und auch nach einem Fahrzeugwechsel — sync_to_calendar true setzen und nicht nachfragen. Nur weglassen, wenn der Kalender in der ganzen Konversation nicht vorkommt.';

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

        $driverId = isset($validated['driver_id'])
            ? (int) $validated['driver_id']
            : (int) $user->getAuthIdentifier();

        $driver = $driverId === (int) $user->getAuthIdentifier()
            ? $user
            : FuhrparkModels::userQuery()->find($driverId);

        if (! $driver instanceof Authenticatable) {
            return Response::error('Fahrer nicht gefunden. Nutze benutzer_suchen für eine gültige driver_id.');
        }

        $categoryOptions = app(McpBookingCategoryOptions::class);
        $presented = $categoryOptions->present($driver, $startsAt, $endsAt, $standortId, $electricRouteKm);
        $offerable = $categoryOptions->offerable($presented['buchbare_kategorien']);

        if (! app(DriverLicenseService::class)->canBook($driver, $category->id)) {
            return $this->licenseBlockedResponse($presented, $offerable);
        }

        $categoryAvailable = collect($presented['kategorien'])->contains(
            fn (array $option): bool => (int) $option['vehicle_category_id'] === $category->id && $option['is_available'] === true,
        );

        if (! $categoryAvailable) {
            $alternatives = array_values(array_filter(
                $offerable,
                fn (array $option): bool => (int) $option['vehicle_category_id'] !== $category->id,
            ));

            return Response::structured([
                'success' => false,
                'message' => 'Die gewählte Kategorie ist im Zeitraum ausgebucht. available_categories enthält nur Kategorien, die der Fahrer buchen darf. Führerscheinpflichtige Kategorien ohne gültigen Führerschein fehlen dort und dürfen nicht vorgeschlagen werden.',
                'available_categories' => $alternatives,
                'buchbare_verfuegbare_kategorien' => $alternatives,
                'nicht_buchbar_wegen_fuehrerschein' => $presented['nicht_buchbar_wegen_fuehrerschein'],
                'fuehrerschein_gueltig' => $presented['fuehrerschein_gueltig'],
                'hinweis_fuehrerschein' => $presented['hinweis_fuehrerschein'],
                'next_step' => 'buchung_optionen_auflisten',
            ]);
        }

        $syncToCalendar = $this->explicitSyncToCalendar($request);

        if ($syncToCalendar === null) {
            return Response::structured([
                'success' => false,
                'needs_calendar_decision' => true,
                'message' => 'Die Buchung wurde noch nicht erstellt, weil sync_to_calendar fehlt. Kalender meint immer den Outlook-Kalender — nie nachfragen, ob Outlook gemeint ist. Steht im Chat bereits, dass die Fahrt in den Kalender soll (auch ohne das Wort Outlook, auch wenn danach das Fahrzeug gewechselt wurde), diesen Aufruf sofort mit sync_to_calendar true wiederholen und den Nutzer nicht fragen. Eine ausdrückliche Absage ist false. Nur wenn der Kalender in der gesamten Konversation gar nicht vorkommt, die question einmal stellen und auf die Antwort warten. Nicht raten.',
                'question' => 'Soll ich für diese Buchung einen Eintrag in deinem Outlook-Kalender anlegen?',
                'next_step' => 'wenn_kalender_schon_zugesagt_sofort_sync_to_calendar_true_sonst_einmal_fragen',
            ]);
        }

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
            $errors = $exception->errors();
            $messages = collect($errors)->flatten()->implode(' ');

            if (str_contains($messages, 'Führerschein')) {
                return $this->licenseBlockedResponse($presented, $offerable, $errors);
            }

            return Response::structured([
                'success' => false,
                'message' => 'Buchung konnte nicht erstellt werden.',
                'errors' => $errors,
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
                ->description('true, wenn der Nutzer die Fahrt in den Kalender eintragen will. «Kalender» meint immer Outlook — nicht nachfragen und nicht erneut fragen, wenn die Zusage schon im Chat steht, auch nach Fahrzeugwechsel. false nur bei ausdrücklicher Absage. Weglassen nur, wenn der Kalender in der ganzen Konversation nicht vorkommt.')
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
            'reason' => $schema->string()->nullable(),
            'buchbare_verfuegbare_kategorien' => $schema->array()->nullable(),
            'nicht_buchbar_wegen_fuehrerschein' => $schema->array()->nullable(),
            'fuehrerschein_gueltig' => $schema->boolean()->nullable(),
            'hinweis_fuehrerschein' => $schema->string()->nullable(),
        ];
    }

    /**
     * @param  array{
     *     fuehrerschein_gueltig: bool,
     *     kategorien: list<array<string, mixed>>,
     *     buchbare_kategorien: list<array<string, mixed>>,
     *     nicht_buchbar_wegen_fuehrerschein: list<array<string, mixed>>,
     *     hinweis_fuehrerschein: string
     * }  $presented
     * @param  list<array<string, mixed>>  $offerable
     * @param  array<string, list<string>>  $errors
     */
    private function licenseBlockedResponse(array $presented, array $offerable, array $errors = []): ResponseFactory
    {
        return Response::structured([
            'success' => false,
            'reason' => 'fehlender_fuehrerschein',
            'message' => 'Der Fahrer hat keinen gültigen Führerschein für diese Kategorie. Nur Kategorien aus buchbare_verfuegbare_kategorien vorschlagen. Das sind Kategorien ohne Führerscheinpflicht. Keine andere führerscheinpflichtige Kategorie nennen, auch wenn sie frei oder elektrisch ist. Frühere Kategorie-Listen ignorieren.',
            'errors' => $errors === [] ? null : $errors,
            'available_categories' => $offerable,
            'buchbare_verfuegbare_kategorien' => $offerable,
            'nicht_buchbar_wegen_fuehrerschein' => $presented['nicht_buchbar_wegen_fuehrerschein'],
            'fuehrerschein_gueltig' => $presented['fuehrerschein_gueltig'],
            'hinweis_fuehrerschein' => $presented['hinweis_fuehrerschein'],
            'next_step' => 'nur_buchbare_verfuegbare_kategorien_anbieten',
        ]);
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
