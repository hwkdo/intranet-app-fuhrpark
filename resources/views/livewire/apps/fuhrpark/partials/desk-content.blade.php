    <x-intranet-app-fuhrpark::section icon="map-pin" title="Fahrzeugstandort" description="Ausgabe und Rückgabe für den gewählten Standort">
        <div class="divide-y divide-[#d0e3f9] px-5 dark:divide-white/10">
            <x-intranet-app-fuhrpark::row label="Standort" wide>
                <flux:select
                    wire:model.live="deskStandortId"
                    variant="listbox"
                    searchable
                    placeholder="Fahrzeugstandort wählen…"
                >
                    @foreach ($this->deskVehicleStandorte as $standort)
                        <flux:select.option value="{{ $standort->id }}">{{ $standort->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </x-intranet-app-fuhrpark::row>
        </div>
    </x-intranet-app-fuhrpark::section>

    <div class="grid gap-4 lg:grid-cols-2">
        <x-intranet-app-fuhrpark::section icon="arrow-right-start-on-rectangle" title="Erwartete Abholungen" description="Heute zur Ausgabe vorgesehen">
            <div wire:key="desk-handouts-{{ $this->expectedHandouts->pluck('id')->join('-') }}" wire:replace>
                @if ($this->expectedHandouts->isEmpty())
                    <div class="p-5">
                        <x-intranet-app-fuhrpark::empty icon="clipboard-document-list" title="Keine Abholungen">
                            Für heute sind keine Ausgaben vorgemerkt.
                        </x-intranet-app-fuhrpark::empty>
                    </div>
                @else
                <flux:table>
                    <flux:table.columns>
                        <flux:table.column>Fahrzeug</flux:table.column>
                        <flux:table.column>Fahrer</flux:table.column>
                        <flux:table.column>Zeit</flux:table.column>
                        <flux:table.column></flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @foreach($this->expectedHandouts as $booking)
                            <flux:table.row :key="'handout-'.$booking->id">
                                <flux:table.cell>{{ $booking->vehicle->license_plate }}</flux:table.cell>
                                <flux:table.cell>{{ $booking->driver->name ?? '-' }}</flux:table.cell>
                                <flux:table.cell>{{ $booking->starts_at->format('H:i') }}</flux:table.cell>
                                <flux:table.cell>
                                    <flux:button size="sm" wire:click="openHandout({{ $booking->id }})">Ausgeben</flux:button>
                                </flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
                @endif
            </div>
        </x-intranet-app-fuhrpark::section>

        <x-intranet-app-fuhrpark::section
            icon="arrow-path"
            :title="$showAllVehiclesOnRoad ? 'Fahrzeuge unterwegs' : 'Erwartete Rückgaben'"
            description="Rückgaben am gewählten Standort"
        >
            <x-slot:actions>
                <x-intranet-app-fuhrpark::pill wire:click="$set('showAllVehiclesOnRoad', false)" :active="! $showAllVehiclesOnRoad">Nur erwartete</x-intranet-app-fuhrpark::pill>
                <x-intranet-app-fuhrpark::pill wire:click="$set('showAllVehiclesOnRoad', true)" :active="$showAllVehiclesOnRoad">Alle Fahrzeuge</x-intranet-app-fuhrpark::pill>
            </x-slot:actions>

            <div wire:key="desk-returns-{{ $showAllVehiclesOnRoad ? 'all' : 'today' }}-{{ $this->expectedReturns->pluck('id')->join('-') }}" wire:replace>
                @if ($this->expectedReturns->isEmpty())
                    <div class="p-5">
                        <x-intranet-app-fuhrpark::empty icon="arrow-path" :title="$showAllVehiclesOnRoad ? 'Keine Fahrzeuge unterwegs' : 'Keine Rückgaben'">
                            {{ $showAllVehiclesOnRoad ? 'Aktuell ist kein Fahrzeug unterwegs.' : 'Für heute werden keine Rückgaben erwartet.' }}
                        </x-intranet-app-fuhrpark::empty>
                    </div>
                @else
                <flux:table>
                    <flux:table.columns>
                        <flux:table.column>Fahrzeug</flux:table.column>
                        <flux:table.column>Fahrer</flux:table.column>
                        @if ($showAllVehiclesOnRoad)
                            <flux:table.column>Rückgabe erwartet</flux:table.column>
                        @endif
                        <flux:table.column></flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @foreach($this->expectedReturns as $booking)
                            <flux:table.row :key="'return-'.$booking->id">
                                <flux:table.cell>{{ $booking->vehicle->license_plate }}</flux:table.cell>
                                <flux:table.cell>{{ $booking->driver->name ?? '-' }}</flux:table.cell>
                                @if ($showAllVehiclesOnRoad)
                                    <flux:table.cell>{{ $booking->ends_at->format('d.m.Y H:i') }}</flux:table.cell>
                                @endif
                                <flux:table.cell>
                                    <flux:button size="sm" wire:click="openReturn({{ $booking->id }})">Rückgabe</flux:button>
                                </flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
                @endif
            </div>
        </x-intranet-app-fuhrpark::section>
    </div>

    <flux:modal wire:model="showHandoutModal" class="w-full md:max-w-5xl">
        <flux:heading size="lg" class="text-[#073070] dark:text-white">Fahrzeug ausgeben</flux:heading>
        @if($showHandoutModal && $this->selectedBooking)
            <p class="mt-1 text-sm text-slate-600 dark:text-white/70">{{ $this->selectedBooking->vehicle->license_plate }}</p>

            @if ($this->handoutBlockedByPredecessor && $this->handoutPredecessor)
                <div class="mt-4">
                    <x-intranet-app-fuhrpark::note icon="exclamation-triangle" title="Ausgabe blockiert">
                        Diese Buchung kann nicht ausgegeben werden, da die Vorgängerbuchung noch nicht zurückgegeben wurde.
                    </x-intranet-app-fuhrpark::note>
                </div>

                <div class="mt-4 divide-y divide-[#d0e3f9] dark:divide-white/10">
                    <p class="py-3 text-sm font-semibold text-[#073070] dark:text-white">Vorgängerbuchung</p>
                    <x-intranet-app-fuhrpark::row label="Kennzeichen">{{ $this->handoutPredecessor->vehicle->license_plate }}</x-intranet-app-fuhrpark::row>
                    <x-intranet-app-fuhrpark::row label="Fahrer">{{ $this->handoutPredecessor->driver->name ?? '–' }}</x-intranet-app-fuhrpark::row>
                    <x-intranet-app-fuhrpark::row label="Zeitraum">
                        {{ $this->handoutPredecessor->starts_at->format('d.m.Y H:i') }}
                        –
                        {{ $this->handoutPredecessor->ends_at->format('d.m.Y H:i') }}
                    </x-intranet-app-fuhrpark::row>
                    <x-intranet-app-fuhrpark::row label="Status">{{ $this->handoutPredecessorStatus?->label() ?? '–' }}</x-intranet-app-fuhrpark::row>
                </div>
            @else
                <div class="mt-2 divide-y divide-[#d0e3f9] dark:divide-white/10">
                    <x-intranet-app-fuhrpark::row label="Fahrer" wide>
                        <flux:select
                            wire:model.live="handoutDriverId"
                            variant="listbox"
                            searchable
                            placeholder="Fahrer auswählen…"
                        >
                            @foreach ($this->handoutDrivers as $user)
                                <flux:select.option value="{{ $user->id }}">{{ $user->name }}</flux:select.option>
                            @endforeach
                        </flux:select>
                    </x-intranet-app-fuhrpark::row>
                </div>

                <div class="mt-4" wire:key="handout-signopad-{{ $handoutDriverId }}">
                    <livewire:signopad.signpad
                        :fields="[]"
                        text-oben="Fahrzeugübergabe {{ $this->selectedBooking->vehicle->license_plate }}"
                        text-unten="{{ $this->selectedHandoutDriverName }}"
                        :key="'signpad-'.$handoutDriverId"
                    />
                </div>

                @if ($signatureData)
                    <div class="mt-4">
                        <x-intranet-app-fuhrpark::note icon="check-circle" title="Unterschrift erfasst">
                            Sie können die Ausgabe jetzt bestätigen.
                        </x-intranet-app-fuhrpark::note>
                    </div>
                @else
                    <p class="mt-4 text-sm text-slate-600 dark:text-white/70">
                        Bitte zuerst die Unterschrift am Signopad erfassen.
                    </p>
                @endif

                <flux:button
                    class="mt-4"
                    variant="primary"
                    wire:click="confirmHandout"
                    :disabled="! $signatureData || ! $handoutDriverId"
                >
                    Ausgabe bestätigen
                </flux:button>
            @endif
        @endif
    </flux:modal>

    <flux:modal wire:model="showReturnModal" class="w-full md:max-w-5xl">
        <flux:heading size="lg" class="text-[#073070] dark:text-white">Fahrzeug zurücknehmen</flux:heading>
        @if ($showReturnModal && $this->selectedBooking)
        <div class="mt-2 divide-y divide-[#d0e3f9] dark:divide-white/10">
            <x-intranet-app-fuhrpark::row label="KM Anfang">
                {{ $this->selectedBooking->km_start === null ? '–' : number_format((int) $this->selectedBooking->km_start, 0, ',', '.') }}
            </x-intranet-app-fuhrpark::row>
            <x-intranet-app-fuhrpark::row label="KM Ende">
                <flux:input
                    wire:model.live.debounce.300ms="returnKmEnd"
                    type="number"
                    :min="$this->selectedBooking->km_start ?? 0"
                />
                <flux:error name="returnKmEnd" />
            </x-intranet-app-fuhrpark::row>
            @if ($this->returnKmDriven !== null)
                @if ($this->returnKmDriven < 0)
                    <x-intranet-app-fuhrpark::note class="my-4" icon="exclamation-triangle" title="Gefahrene Kilometer: {{ number_format($this->returnKmDriven, 0, ',', '.') }}">
                        Gefahrene Kilometer dürfen nicht negativ sein.
                    </x-intranet-app-fuhrpark::note>
                @elseif ($this->returnKmNeedsConfirmation)
                    <x-intranet-app-fuhrpark::note class="my-4" icon="exclamation-triangle" title="Gefahrene Kilometer: {{ number_format($this->returnKmDriven, 0, ',', '.') }}">
                        Mehr als 200 Kilometer gefahren. Sind Sie sicher, dass diese Angaben korrekt sind?
                    </x-intranet-app-fuhrpark::note>
                    <div class="py-4">
                        <flux:checkbox
                            wire:model.live="returnKmHighConfirmed"
                            label="Ja, es wurden {{ number_format($this->returnKmDriven, 0, ',', '.') }} Kilometer gefahren."
                        />
                        <flux:error name="returnKmHighConfirmed" />
                    </div>
                @else
                    <x-intranet-app-fuhrpark::note class="my-4" icon="check-circle" title="Gefahrene Kilometer: {{ number_format($this->returnKmDriven, 0, ',', '.') }}" />
                @endif
            @endif
            <x-intranet-app-fuhrpark::row label="Schlüssel">
                <flux:checkbox wire:model="returnChecklist.key" />
            </x-intranet-app-fuhrpark::row>
            <x-intranet-app-fuhrpark::row label="Führerschein">
                <flux:checkbox wire:model="returnChecklist.license" />
            </x-intranet-app-fuhrpark::row>
            <x-intranet-app-fuhrpark::row label="Tankkarte">
                <flux:checkbox wire:model="returnChecklist.fuel_card" />
            </x-intranet-app-fuhrpark::row>
            <x-intranet-app-fuhrpark::row label="Schaden">
                <flux:checkbox wire:model="returnHasDamage" />
            </x-intranet-app-fuhrpark::row>
            @if($returnHasDamage)
                <x-intranet-app-fuhrpark::row label="Schadensbeschreibung" wide>
                    <flux:textarea wire:model="returnDamageNote" />
                </x-intranet-app-fuhrpark::row>
            @endif
        </div>
        <div class="mt-4 space-y-4">

            <div wire:key="return-signopad-{{ $selectedBookingId }}">
                <livewire:signopad.signpad
                    :fields="[]"
                    text-oben="Fahrzeugrückgabe {{ $this->selectedBooking->vehicle->license_plate }}"
                    text-unten="{{ $this->selectedBooking->driver->name ?? '' }}"
                    :key="'return-signpad-'.$selectedBookingId"
                />
            </div>

            @if ($returnSignatureData)
                <x-intranet-app-fuhrpark::note icon="check-circle" title="Unterschrift erfasst">
                    Sie können die Rückgabe jetzt bestätigen.
                </x-intranet-app-fuhrpark::note>
            @else
                <p class="text-sm text-slate-600 dark:text-white/70">
                    Bitte zuerst die Unterschrift am Signopad erfassen.
                </p>
            @endif

            <flux:button
                variant="primary"
                wire:click="confirmReturn"
                :disabled="! $returnSignatureData || $this->returnKmDriven === null || $this->returnKmDriven < 0 || ($this->returnKmNeedsConfirmation && ! $returnKmHighConfirmed)"
            >
                Rückgabe bestätigen
            </flux:button>
        </div>
        @endif
    </flux:modal>
