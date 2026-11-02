<?php

declare(strict_types=1);

namespace Hwkdo\IntranetAppFuhrpark\Mcp\Servers;

use Hwkdo\IntranetAppBase\Mcp\Tools\BenutzerSuchenTool;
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
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Prompt;
use Laravel\Mcp\Server\Tool;

class FuhrparkServer extends Server
{
    protected string $name = 'Fuhrpark Server';

    protected string $version = '1.0.0';

    protected string $instructions = 'Dieser Server verwaltet Fuhrpark-Buchungen (Fahrzeugbuchungen). Zu Beginn jeder Konversation zuerst fehlende_fahrtenbuecher_anzeigen aufrufen; wenn count > 0, den Nutzer prominent auf fehlende Fahrtenbucheinträge hinweisen. Buchungen gegenüber Nutzern immer mit «bezeichnung» (Zweck + Datum/Uhrzeit) nennen — nie nur ID. Links an Nutzer: fuhrpark_app_links oder url-Felder aus Tool-Antworten — niemals localhost erfinden. Schreibende Aktionen: Erfolg nur bei success=true und verified=true melden; buchung_detail/buchungen_anzeigen ändern nichts; löschen nur via buchung_loeschen, umbuchen nur via buchung_umbuchen. Relative Zeitangaben («morgen», «heute») anhand des vom Client gelieferten Zeitbezugs in ISO-8601 umrechnen. Übersicht: buchungen_anzeigen. Details: buchung_detail (can_cancel, can_update). Fahrtenbuch: fahrtenbuch_eintragen. Neue Buchung: buchung_optionen_auflisten, dann buchung_erstellen. Alternativen nur aus buchbare_kategorien mit is_available true. Ohne gültigen Führerschein keine führerscheinpflichtige Kategorie vorschlagen, auch wenn sie frei ist; nicht_buchbar_wegen_fuehrerschein niemals anbieten. «Kalender» meint immer den Outlook-Kalender; nie nachfragen, ob Outlook gemeint ist. Hat der Nutzer die Fahrt in den Kalender eintragen lassen — auch früher im Chat und auch nach einem Fahrzeugwechsel — sync_to_calendar true setzen und buchen. Eine ausdrückliche Absage ist false. Nur wenn der Kalender in der ganzen Konversation nicht vorkommt, den Parameter weglassen. Dann setzt das Tool needs_calendar_decision und legt nichts an: zuerst den Chat prüfen und bei vorhandener Zusage sofort mit true wiederholen, sonst einmal fragen. Nicht still false annehmen. Umbuchen: buchung_umbuchen_pruefen, dann buchung_umbuchen (nur reserved/handed_out); auch dort nur Kategorien anbieten, die der Fahrer buchen darf. Löschen: buchung_loeschen wenn can_cancel; bei overdue/no_show reason Pflicht. Bei E-Fahrzeugen ist electric_route_km die vom Nutzer genannte Fahrstrecke in km (z. B. «ungefähr 100 km» → 100), nicht die Reichweite des Fahrzeugs. Steht die Strecke schon im Chat, diesen Wert übergeben und nicht erneut fragen. fahrzeug_reichweite_km ist nur die typische Reichweite der Kategorie.';

    /**
     * @var array<int, class-string<Tool>>
     */
    protected array $tools = [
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
    ];

    /**
     * @var array<int, class-string<Server\Resource>>
     */
    protected array $resources = [];

    /**
     * @var array<int, class-string<Prompt>>
     */
    protected array $prompts = [];
}
