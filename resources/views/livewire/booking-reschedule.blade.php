<div>
    <flux:modal wire:model.self="showModal" class="md:w-lg">
        <flux:heading size="lg" class="text-[#073070] dark:text-white">Umbuchen</flux:heading>
        <div class="mt-2 divide-y divide-[#d0e3f9] dark:divide-white/10">
            <x-intranet-app-fuhrpark::row label="Von" wide>
                <div class="grid grid-cols-2 gap-2">
                    <flux:input wire:model.live="rescheduleStartDate" type="date" />
                    <flux:input wire:model.live="rescheduleStartTime" type="time" />
                </div>
            </x-intranet-app-fuhrpark::row>
            <x-intranet-app-fuhrpark::row label="Bis" wide>
                <div class="grid grid-cols-2 gap-2">
                    <flux:input wire:model.live="rescheduleEndDate" type="date" />
                    <flux:input wire:model.live="rescheduleEndTime" type="time" />
                </div>
            </x-intranet-app-fuhrpark::row>
        </div>
        <div class="mt-4 space-y-4">
            <div class="flex justify-end">
                <flux:button variant="primary" wire:click="checkRescheduleAvailability">Verfügbarkeit prüfen</flux:button>
            </div>

            @if ($rescheduleChecked)
                @if ($this->rescheduleAvailability->noneAvailable)
                    <x-intranet-app-fuhrpark::empty icon="truck" title="Kein Fahrzeug frei">
                        Im gewählten Zeitraum ist in keiner Kategorie ein Fahrzeug verfügbar.
                    </x-intranet-app-fuhrpark::empty>
                @else
                    @if ($this->rescheduleAvailability->hasSameCategoryAlternatives())
                        @if ($this->canSelectRescheduleVehicle)
                            <div class="divide-y divide-[#d0e3f9] dark:divide-white/10">
                                <x-intranet-app-fuhrpark::row label="Gleiches Fahrzeug bevorzugen">
                                    <flux:checkbox wire:model.live="reschedulePreferSameVehicle" />
                                </x-intranet-app-fuhrpark::row>
                            </div>
                            <p class="text-sm font-medium text-[#073070] dark:text-white">Freie Fahrzeuge in Ihrer Kategorie</p>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($this->rescheduleAvailability->sameCategory as $vehicle)
                                    <x-intranet-app-fuhrpark::pill
                                        wire:key="reschedule-same-{{ $vehicle->id }}"
                                        wire:click="selectRescheduleVehicle({{ $vehicle->id }})"
                                        :active="$rescheduleVehicleId === $vehicle->id"
                                    >
                                        {{ $vehicle->license_plate }}
                                        @if ($this->selectedBooking && $vehicle->id === $this->selectedBooking->vehicle_id)
                                            (bisheriges Fahrzeug)
                                        @endif
                                    </x-intranet-app-fuhrpark::pill>
                                @endforeach
                            </div>
                        @else
                            <x-intranet-app-fuhrpark::note icon="truck">
                                In Ihrer Kategorie ist ein Fahrzeug verfügbar. Es wird automatisch das beste Fahrzeug zugewiesen.
                            </x-intranet-app-fuhrpark::note>
                        @endif
                    @elseif (! $this->canSelectRescheduleVehicle)
                        <x-intranet-app-fuhrpark::note icon="exclamation-triangle" title="Kategorie ausgebucht">
                            In Ihrer Kategorie ist im gewählten Zeitraum kein Fahrzeug frei. Bitte wählen Sie eine andere Kategorie.
                        </x-intranet-app-fuhrpark::note>
                    @endif

                    @if (
                        $this->rescheduleAvailability->hasOtherCategoryAlternatives()
                        && ($this->canSelectRescheduleVehicle || ! $this->rescheduleAvailability->hasSameCategoryAlternatives())
                    )
                        @if ($this->canSelectRescheduleVehicle && ! $this->rescheduleAvailability->hasSameCategoryAlternatives())
                            <x-intranet-app-fuhrpark::note icon="exclamation-triangle" title="Kategorie ausgebucht">
                                In Ihrer Kategorie ist im gewählten Zeitraum kein Fahrzeug frei. Bitte wählen Sie eine andere Kategorie und ein konkretes Fahrzeug.
                            </x-intranet-app-fuhrpark::note>
                        @endif

                        <p class="text-sm font-medium text-[#073070] dark:text-white">
                            @if ($this->canSelectRescheduleVehicle && $this->rescheduleAvailability->hasSameCategoryAlternatives())
                                Weitere verfügbare Kategorien
                            @else
                                Verfügbare Kategorien
                            @endif
                        </p>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($this->rescheduleAvailability->otherCategories as $group)
                                <x-intranet-app-fuhrpark::pill
                                    wire:key="reschedule-cat-{{ $group->category->id }}"
                                    wire:click="selectRescheduleOtherCategory({{ $group->category->id }})"
                                    :active="$this->canSelectRescheduleVehicle && $rescheduleOtherCategoryId === $group->category->id"
                                    wire:loading.attr="disabled"
                                    wire:target="selectRescheduleOtherCategory"
                                >
                                    {{ $group->category->name }}
                                    ({{ $group->vehicles->count() }} frei)
                                </x-intranet-app-fuhrpark::pill>
                            @endforeach
                        </div>

                        @if ($this->canSelectRescheduleVehicle && $rescheduleOtherCategoryId && $this->rescheduleOtherCategoryVehicles->isNotEmpty())
                            <p class="text-sm font-medium text-[#073070] dark:text-white">Freie Fahrzeuge in dieser Kategorie</p>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($this->rescheduleOtherCategoryVehicles as $vehicle)
                                    <x-intranet-app-fuhrpark::pill
                                        wire:key="reschedule-other-{{ $vehicle->id }}"
                                        wire:click="selectRescheduleVehicle({{ $vehicle->id }})"
                                        :active="$rescheduleVehicleId === $vehicle->id"
                                    >
                                        {{ $vehicle->license_plate }}
                                    </x-intranet-app-fuhrpark::pill>
                                @endforeach
                            </div>
                        @endif
                    @endif

                    @if (
                        ($this->canSelectRescheduleVehicle && $rescheduleVehicleId)
                        || (! $this->canSelectRescheduleVehicle && $rescheduleCategoryId && $this->rescheduleAvailability->hasSameCategoryAlternatives())
                    )
                        <flux:button variant="primary" wire:click="confirmReschedule">Umbuchen bestätigen</flux:button>
                    @endif
                @endif
            @endif
        </div>
    </flux:modal>
</div>
