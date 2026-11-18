<div class="glass-card space-y-3 p-4" wire:key="vehicle-lock-conflict-{{ $bookingId }}">
    <div class="flex flex-wrap items-start justify-between gap-2">
        <div>
            <flux:heading size="sm">Buchung #{{ $bookingId }}</flux:heading>
            <flux:text class="text-sm text-slate-600 dark:text-white/70">
                {{ $this->booking->starts_at->format('d.m.Y H:i') }}
                –
                {{ $this->booking->ends_at->format('d.m.Y H:i') }}
                @if ($this->booking->driver)
                    · {{ $this->booking->driver->name ?? 'Fahrer #'.$this->booking->driver_id }}
                @endif
            </flux:text>
            @if ($this->booking->description)
                <flux:text class="text-sm">{{ $this->booking->description }}</flux:text>
            @endif
        </div>
    </div>

    @if ($resolved)
        <x-intranet-app-fuhrpark::note icon="check-circle" title="Erledigt">
            @if ($resolution === 'rescheduled')
                Umgebucht auf {{ $this->targetVehicle?->license_plate ?? 'anderes Fahrzeug' }}.
            @else
                Buchung wurde gelöscht.
            @endif
        </x-intranet-app-fuhrpark::note>
    @else
        @if ($this->hasNoReschedulableCategories)
            <x-intranet-app-fuhrpark::empty icon="exclamation-triangle" title="Keine Kategorie verfügbar">
                Die Buchung kann nur gelöscht werden. Fahrer und Buchender werden per E-Mail informiert.
            </x-intranet-app-fuhrpark::empty>
            <flux:button variant="danger" wire:click="deleteBooking">Löschen</flux:button>
        @else
            <div class="divide-y divide-[#d0e3f9] dark:divide-white/10">
                <x-intranet-app-fuhrpark::row label="Kategorie für Umbuchung" wide>
                    <div class="flex items-center gap-2">
                        <div class="min-w-0 flex-1">
                            <flux:select
                                wire:model.live="categoryId"
                                variant="listbox"
                                placeholder="Kategorie wählen"
                            >
                                @foreach ($this->categoryBookingOptions as $option)
                                    <flux:select.option
                                        :value="$option->category->id"
                                        :disabled="! $option->isAvailable"
                                    >
                                        {{ $option->label() }}
                                    </flux:select.option>
                                @endforeach
                            </flux:select>
                        </div>
                        <flux:button wire:click="checkReschedule" wire:loading.attr="disabled">Prüfen</flux:button>
                    </div>
                </x-intranet-app-fuhrpark::row>
            </div>

            @if ($checked && $targetVehicleId)
                <x-intranet-app-fuhrpark::note icon="check-circle" title="Umbuchbar">
                    <p>Umbuchbar auf {{ $this->targetVehicle->license_plate }}.</p>
                    <div class="mt-2">
                        <flux:button size="sm" variant="primary" wire:click="confirmReschedule">Umbuchen</flux:button>
                    </div>
                </x-intranet-app-fuhrpark::note>
            @elseif ($checked && $notReschedulable)
                <x-intranet-app-fuhrpark::note icon="exclamation-triangle" title="Nicht umbuchbar">
                    <div class="mt-2">
                        <flux:button size="sm" variant="danger" wire:click="deleteBooking">Löschen</flux:button>
                    </div>
                </x-intranet-app-fuhrpark::note>
            @endif
        @endif
    @endif
</div>
