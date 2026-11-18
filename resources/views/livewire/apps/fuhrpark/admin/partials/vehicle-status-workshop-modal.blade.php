<flux:modal wire:model="showWorkshopModal" class="md:w-lg">
    <flux:heading size="lg">Werkstattfahrt</flux:heading>

    <div class="mt-4 space-y-4">
        @if ($this->activeWorkshopBooking)
            <x-intranet-app-fuhrpark::note icon="wrench-screwdriver" title="Werkstattfahrt läuft">
                <p>Fahrer: {{ $this->activeWorkshopBooking->driver?->name ?? '–' }}</p>
                <p>
                    Von {{ $this->activeWorkshopBooking->starts_at->format('d.m.Y H:i') }}
                    bis {{ $this->activeWorkshopBooking->ends_at->format('d.m.Y H:i') }}
                </p>
            </x-intranet-app-fuhrpark::note>
        @else
            <p class="text-sm text-slate-600 dark:text-white/70">
                Neue Werkstattfahrt für {{ $this->statusVehicle?->license_plate }} anlegen.
            </p>

            <div class="divide-y divide-[#d0e3f9] dark:divide-white/10">
                <x-intranet-app-fuhrpark::row label="Fahrer" wide>
                    <flux:select
                        wire:model="workshopDriverId"
                        variant="listbox"
                        searchable
                        placeholder="Fahrer auswählen…"
                    >
                        @foreach ($this->workshopDrivers as $user)
                            <flux:select.option value="{{ $user->id }}">{{ $user->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </x-intranet-app-fuhrpark::row>
                <x-intranet-app-fuhrpark::row label="Werkstatt von">
                    <flux:input wire:model="workshopStart" type="datetime-local" />
                </x-intranet-app-fuhrpark::row>
                <x-intranet-app-fuhrpark::row label="Werkstatt bis">
                    <flux:input wire:model="workshopEnd" type="datetime-local" />
                </x-intranet-app-fuhrpark::row>
            </div>
            <div class="flex justify-end">
                <flux:button variant="primary" wire:click="createWorkshop">Werkstattfahrt anlegen</flux:button>
            </div>
        @endif
    </div>
</flux:modal>
