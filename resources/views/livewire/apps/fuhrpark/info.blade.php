<?php

use Hwkdo\IntranetAppFuhrpark\Services\DriverLicenseService;
use function Livewire\Volt\{computed, title};

title('Fuhrpark - App-Info');

$driverLicenseService = computed(fn () => app(DriverLicenseService::class));

$license = computed(fn () => $this->driverLicenseService->licenseFor(auth()->user()));

$isValid = computed(fn () => $this->driverLicenseService->isValid(auth()->user()));

$isExpiringSoon = computed(fn () => $this->driverLicenseService->isExpiringSoon(auth()->user()));

$licenseBlocksSelfBooking = computed(fn () => ! app(DriverLicenseService::class)->isValid(auth()->user()));

?>
<div>
    <x-intranet-app-fuhrpark::fuhrpark-layout heading="App-Info" subheading="Installierte Version und Release-Historie" icon="information-circle">
        <div class="space-y-4">
            @if ($this->license)
                <x-intranet-app-fuhrpark::section icon="identification" title="Führerschein" description="Kontrollstatus Ihrer Fahrerlaubnis">
                    <div class="divide-y divide-[#d0e3f9] px-5 dark:divide-white/10">
                        <x-intranet-app-fuhrpark::row label="Kontrolle Personalwesen gültig bis">
                            {{ $this->license->valid_until->format('d.m.Y') }}
                        </x-intranet-app-fuhrpark::row>
                        @if ($this->license->restricted_until)
                            <x-intranet-app-fuhrpark::row label="Amtliche Befristung">
                                {{ $this->license->restricted_until->format('d.m.Y') }}
                            </x-intranet-app-fuhrpark::row>
                        @endif
                    </div>

                    @if (! $this->isValid)
                        <div class="px-5 pb-5">
                            <x-intranet-app-fuhrpark::note icon="exclamation-triangle" title="Führerschein ungültig">
                                Ihr Führerschein ist nicht mehr gültig. Bitte wenden Sie sich an die Abteilung Personalwesen.
                            </x-intranet-app-fuhrpark::note>
                        </div>
                    @elseif ($this->isExpiringSoon)
                        <div class="px-5 pb-5">
                            <x-intranet-app-fuhrpark::note icon="exclamation-triangle" title="Führerschein läuft ab">
                                Ihr Führerschein läuft in Kürze ab. Bitte wenden Sie sich an die Abteilung Personalwesen.
                            </x-intranet-app-fuhrpark::note>
                        </div>
                    @endif
                </x-intranet-app-fuhrpark::section>
            @else
                <x-intranet-app-fuhrpark::empty icon="identification" title="Keine Führerscheinkontrolle">
                    Ihr Führerschein wurde noch nicht durch die Abteilung Personalwesen kontrolliert. Bitte setzen Sie sich mit der Abteilung Personalwesen in Verbindung.
                </x-intranet-app-fuhrpark::empty>
            @endif

            @if ($this->licenseBlocksSelfBooking)
                <x-intranet-app-fuhrpark::note icon="no-symbol" title="Selbstbuchung gesperrt">
                    Sie können ohne gültigen Führerschein keine Fahrzeuge in Kategorien mit Führerscheinpflicht für sich selbst buchen. Kategorien ohne Führerscheinpflicht und Buchungen für andere Fahrer sind weiterhin möglich.
                </x-intranet-app-fuhrpark::note>
            @endif

            <div class="glass-card overflow-hidden p-5">
                @livewire('intranet-app-base::app-info', ['appIdentifier' => 'fuhrpark'])
            </div>
        </div>
    </x-intranet-app-fuhrpark::fuhrpark-layout>
</div>
