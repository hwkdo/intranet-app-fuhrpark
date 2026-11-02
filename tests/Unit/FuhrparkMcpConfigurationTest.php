<?php

declare(strict_types=1);

use Hwkdo\IntranetAppBase\Mcp\Tools\BenutzerSuchenTool;
use Hwkdo\IntranetAppFuhrpark\Mcp\Servers\FuhrparkServer;
use Hwkdo\IntranetAppFuhrpark\Mcp\Tools\BuchungDetailTool;
use Hwkdo\IntranetAppFuhrpark\Mcp\Tools\BuchungenAnzeigenTool;
use Hwkdo\IntranetAppFuhrpark\Mcp\Tools\BuchungErstellenTool;
use Hwkdo\IntranetAppFuhrpark\Mcp\Tools\BuchungLoeschenTool;
use Hwkdo\IntranetAppFuhrpark\Mcp\Tools\BuchungOptionenAuflistenTool;
use Hwkdo\IntranetAppFuhrpark\Mcp\Tools\BuchungUmbuchenPruefenTool;
use Hwkdo\IntranetAppFuhrpark\Mcp\Tools\BuchungUmbuchenTool;
use Hwkdo\IntranetAppFuhrpark\Mcp\Tools\FahrtenbuchEintragenTool;
use Hwkdo\IntranetAppFuhrpark\Mcp\Tools\FehlendeFahrtenbuecherAnzeigenTool;
use Hwkdo\IntranetAppFuhrpark\Mcp\Tools\FuhrparkAppLinksTool;
use Hwkdo\IntranetAppFuhrpark\Support\FuhrparkAiChatSystemPrompt;

it('registriert die MCP tools in der erwarteten Reihenfolge', function (): void {
    $reflection = new ReflectionClass(FuhrparkServer::class);
    $defaultProperties = $reflection->getDefaultProperties();

    expect($defaultProperties['tools'])->toBe([
        BenutzerSuchenTool::class,
        FuhrparkAppLinksTool::class,
        FehlendeFahrtenbuecherAnzeigenTool::class,
        BuchungenAnzeigenTool::class,
        BuchungDetailTool::class,
        BuchungOptionenAuflistenTool::class,
        BuchungErstellenTool::class,
        BuchungUmbuchenPruefenTool::class,
        BuchungUmbuchenTool::class,
        BuchungLoeschenTool::class,
        FahrtenbuchEintragenTool::class,
    ]);
});

it('hat klare server instructions fuer den buchungs flow', function (): void {
    $reflection = new ReflectionClass(FuhrparkServer::class);
    $defaultProperties = $reflection->getDefaultProperties();
    $instructions = $defaultProperties['instructions'];

    expect($instructions)
        ->toContain('buchungen_anzeigen')
        ->toContain('buchung_detail')
        ->toContain('buchung_optionen_auflisten')
        ->toContain('buchung_erstellen')
        ->toContain('buchung_umbuchen_pruefen')
        ->toContain('buchung_umbuchen')
        ->toContain('buchung_loeschen')
        ->toContain('verified')
        ->toContain('buchung_loeschen')
        ->toContain('fahrtenbuch_eintragen')
        ->toContain('fehlende_fahrtenbuecher_anzeigen')
        ->toContain('returned')
        ->toContain('sync_to_calendar')
        ->toContain('needs_calendar_decision')
        ->toContain('meint immer den Outlook-Kalender')
        ->toContain('ohne gültigen Führerschein')
        ->toContain('genannte Fahrstrecke')
        ->toContain('fahrzeug_reichweite_km');
});

it('erklaert die e-fahrstrecke als genannte kilometer statt reichweite', function (): void {
    $prompt = FuhrparkAiChatSystemPrompt::additionalPrompt();
    $erstellen = (new ReflectionClass(BuchungErstellenTool::class))->getDefaultProperties()['description'];
    $optionen = (new ReflectionClass(BuchungOptionenAuflistenTool::class))->getDefaultProperties()['description'];

    expect($prompt)
        ->toContain('nicht die Reichweite des Autos')
        ->toContain('ungefähr 100 km')
        ->toContain('Nur fragen, wenn der Nutzer gar keine Kilometer genannt hat')
        ->toContain('meint **immer** den Outlook-Kalender')
        ->toContain('Fahrzeugwechsel')
        ->toContain('nicht_buchbar_wegen_fuehrerschein')
        ->toContain('ohne Führerscheinpflicht')
        ->and($erstellen)->toContain('nicht erneut fragen')
        ->and($erstellen)->toContain('meint immer den Outlook-Kalender')
        ->and($optionen)->toContain('nicht_buchbar_wegen_fuehrerschein');
});
