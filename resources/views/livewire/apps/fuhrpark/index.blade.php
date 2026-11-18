<?php

use function Livewire\Volt\{title};

title('Fuhrpark - Übersicht');

?>
<div>
    <x-intranet-app-fuhrpark::fuhrpark-layout heading="Fuhrpark" subheading="Fahrzeuge buchen, ausgeben und verwalten" icon="truck">
        <x-intranet-app-fuhrpark::section icon="squares-2x2" title="Bereiche" description="Die Navigation führt Sie zu Kalender, Buchungen und Verwaltung.">
            <div class="px-5 py-4 text-sm text-slate-600 dark:text-white/70">
                Über die Leiste wählen Sie Kalender, eigene Buchungen, Team, Zentrale, Führerscheine und die Administration.
            </div>
        </x-intranet-app-fuhrpark::section>
    </x-intranet-app-fuhrpark::fuhrpark-layout>
</div>
