<?php

use function Livewire\Volt\{mount, state, title};

title('Fuhrpark - Admin');

state(['activeTab' => 'fahrzeuge']);

mount(function (): void {
    $tab = request()->query('tab');

    if (is_string($tab) && in_array($tab, [
        'fahrzeuge',
        'kategorien',
        'projekte',
        'buchungen',
        'standorte',
        'einstellungen',
        'hintergrundbild',
        'statistiken',
        'hintergrund',
    ], true)) {
        $this->activeTab = $tab;
    }
});

?>
<div>
<x-intranet-app-fuhrpark::fuhrpark-layout heading="Administration" subheading="Stammdaten, Einstellungen und Statistik" icon="shield-check">
    @php
        $adminTabs = [
            ['name' => 'fahrzeuge', 'icon' => 'truck', 'label' => 'Fahrzeuge'],
            ['name' => 'kategorien', 'icon' => 'tag', 'label' => 'Kategorien'],
            ['name' => 'projekte', 'icon' => 'folder', 'label' => 'Projekte'],
            ['name' => 'buchungen', 'icon' => 'calendar', 'label' => 'Buchungen'],
            ['name' => 'standorte', 'icon' => 'map-pin', 'label' => 'Standorte'],
            ['name' => 'einstellungen', 'icon' => 'cog-6-tooth', 'label' => 'Einstellungen'],
            ['name' => 'hintergrundbild', 'icon' => 'photo', 'label' => 'Hintergrund'],
            ['name' => 'statistiken', 'icon' => 'chart-bar', 'label' => 'Statistik'],
            ['name' => 'hintergrund', 'icon' => 'clock', 'label' => 'Hintergrund'],
        ];
    @endphp

    <div class="glass-card sticky top-3 z-20 p-3" style="--glass-opacity: 0.92">
        <div class="flex flex-wrap gap-1.5" role="tablist" aria-label="Administrationsbereiche">
            @foreach ($adminTabs as $tab)
                <x-intranet-app-fuhrpark::pill
                    wire:key="admin-tab-{{ $tab['name'] }}"
                    :icon="$tab['icon']"
                    :active="$activeTab === $tab['name']"
                    wire:click="$set('activeTab', '{{ $tab['name'] }}')"
                    role="tab"
                    :aria-selected="$activeTab === $tab['name'] ? 'true' : 'false'"
                >{{ $tab['label'] }}</x-intranet-app-fuhrpark::pill>
            @endforeach
        </div>
    </div>

    @if ($activeTab === 'fahrzeuge')
        <div class="min-h-[400px]">
            <livewire:apps.fuhrpark.admin.vehicles lazy />
        </div>
    @elseif ($activeTab === 'kategorien')
        <div class="min-h-[400px]">
            <livewire:apps.fuhrpark.admin.categories lazy />
        </div>
    @elseif ($activeTab === 'projekte')
        <div class="min-h-[400px]">
            <livewire:apps.fuhrpark.admin.projects lazy />
        </div>
    @elseif ($activeTab === 'buchungen')
        <div class="min-h-[400px]">
            <livewire:apps.fuhrpark.admin.bookings lazy />
        </div>
    @elseif ($activeTab === 'standorte')
        <div class="min-h-[400px]">
            <livewire:apps.fuhrpark.admin.standorte lazy />
        </div>
    @elseif ($activeTab === 'einstellungen')
        <div class="min-h-[400px]">
            @livewire('intranet-app-base::admin-settings', [
                'appIdentifier' => 'fuhrpark',
                'settingsModelClass' => '\Hwkdo\IntranetAppFuhrpark\Models\IntranetAppFuhrparkSettings',
                'appSettingsClass' => '\Hwkdo\IntranetAppFuhrpark\Data\AppSettings',
            ], key('fuhrpark-admin-settings'))
        </div>
    @elseif ($activeTab === 'hintergrundbild')
        <div class="glass-card min-h-[400px] overflow-hidden p-5">
            @livewire('intranet-app-base::app-background-image', ['appIdentifier' => 'fuhrpark'], key('fuhrpark-admin-background'))
        </div>
    @elseif ($activeTab === 'statistiken')
        <div class="min-h-[400px]">
            <livewire:apps.fuhrpark.admin.statistics />
        </div>
    @elseif ($activeTab === 'hintergrund')
        <div class="glass-card min-h-[400px] overflow-hidden p-5">
            @livewire('intranet-app-base::background-activities', ['appIdentifier' => 'fuhrpark'], key('fuhrpark-admin-hintergrund'))
        </div>
    @endif
</x-intranet-app-fuhrpark::fuhrpark-layout>
</div>
