<?php

use function Livewire\Volt\{state, title};

title('Fuhrpark - Beispiel');

state(['exampleData' => [
    'name' => 'Beispiel Item',
    'description' => 'Dies ist ein Beispiel-Item für die Fuhrpark App',
    'status' => 'active',
    'created_at' => now()->format('d.m.Y H:i'),
]]);

?>
<div>
<x-intranet-app-fuhrpark::fuhrpark-layout heading="Beispiel-Seite" subheading="Demonstration der Fuhrpark-Funktionalität" icon="squares-2x2">
    <x-intranet-app-fuhrpark::section icon="document-text" title="Beispiel" description="So sieht eine Glaskarte in der Fuhrpark-App aus.">
        <div class="divide-y divide-[#d0e3f9] px-5 dark:divide-white/10">
            <x-intranet-app-fuhrpark::row label="Name">{{ $exampleData['name'] }}</x-intranet-app-fuhrpark::row>
            <x-intranet-app-fuhrpark::row label="Beschreibung" wide>{{ $exampleData['description'] }}</x-intranet-app-fuhrpark::row>
            <x-intranet-app-fuhrpark::row label="Status">{{ $exampleData['status'] }}</x-intranet-app-fuhrpark::row>
            <x-intranet-app-fuhrpark::row label="Angelegt">{{ $exampleData['created_at'] }}</x-intranet-app-fuhrpark::row>
        </div>
        <div class="flex justify-end gap-2 px-5 py-4">
            <flux:button variant="primary" size="sm">Bearbeiten</flux:button>
            <flux:button size="sm">Löschen</flux:button>
        </div>
    </x-intranet-app-fuhrpark::section>
</x-intranet-app-fuhrpark::fuhrpark-layout>
</div>
