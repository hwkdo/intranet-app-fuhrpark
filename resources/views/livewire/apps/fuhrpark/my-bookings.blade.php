<?php

use Hwkdo\IntranetAppFuhrpark\Enums\BookingStatus;
use Hwkdo\IntranetAppFuhrpark\Models\Booking;
use Hwkdo\IntranetAppFuhrpark\Models\Project;
use Hwkdo\IntranetAppFuhrpark\Services\BookingService;
use Hwkdo\IntranetAppFuhrpark\Services\BookingStatusResolver;
use Hwkdo\IntranetAppFuhrpark\Services\LogbookService;
use Illuminate\Support\Facades\Auth;
use function Livewire\Volt\{computed, state, title, on};

title('Fuhrpark - Meine Buchungen');

state([
    'filter' => 'open',
    'showLogbookModal' => false,
    'showViewLogbookModal' => false,
    'showCancelModal' => false,
    'selectedBookingId' => null,
    'cancelReason' => '',
    'logbookRoute' => '',
    'logbookKmCommute' => 0,
    'logbookKmProject' => 0,
    'logbookProjectId' => null,
    'logbookFueled' => false,
    'logbookCleaned' => false,
]);

$bookings = computed(function () {
    $query = Booking::query()
        ->where('driver_id', Auth::id())
        ->with(['vehicle.category', 'handout.returnRecord', 'logbookEntry'])
        ->orderByDesc('starts_at');

    if ($this->filter === 'open') {
        return $query->get()->filter(function (Booking $booking): bool {
            $status = app(BookingStatusResolver::class)->resolve($booking);

            return ! in_array($status, [BookingStatus::Completed], true);
        })->values();
    }

    return $query->limit(100)->get();
});

$projects = computed(fn () => Project::query()->where('active', true)->orderBy('name')->get());

$selectedBooking = computed(fn () => $this->selectedBookingId
    ? Booking::query()->with(['vehicle', 'handout.returnRecord', 'logbookEntry'])->find($this->selectedBookingId)
    : null);

$cancelRequiresReason = computed(function () {
    $booking = $this->selectedBooking;

    if (! $booking) {
        return false;
    }

    return app(BookingStatusResolver::class)->requiresCancellationReason($booking);
});

$selectedLogbookEntry = computed(fn () => $this->selectedBooking?->logbookEntry);

$openLogbook = function (int $bookingId): void {
    $this->selectedBookingId = $bookingId;
    $this->logbookRoute = '';
    $this->logbookKmCommute = 0;
    $this->logbookKmProject = 0;
    $this->showLogbookModal = true;
};

$openViewLogbook = function (int $bookingId): void {
    $booking = Booking::query()->with(['logbookEntry.project', 'vehicle'])->findOrFail($bookingId);
    $this->authorize('viewLogbook', $booking);
    $this->selectedBookingId = $bookingId;
    $this->showViewLogbookModal = true;
};

$saveLogbook = function (): void {
    $this->validate([
        'logbookRoute' => 'required|string|max:500',
        'logbookKmCommute' => 'required|integer|min:0',
        'logbookKmProject' => 'required|integer|min:0',
    ]);

    app(LogbookService::class)->create(Auth::user(), [
        'booking_id' => $this->selectedBookingId,
        'route' => $this->logbookRoute,
        'km_commute' => $this->logbookKmCommute,
        'km_project' => $this->logbookKmProject,
        'project_id' => $this->logbookProjectId,
        'fueled' => $this->logbookFueled,
        'cleaned' => $this->logbookCleaned,
    ]);

    $this->showLogbookModal = false;
};

$openCancel = function (int $bookingId): void {
    $booking = Booking::query()
        ->with(['handout.returnRecord', 'logbookEntry'])
        ->where('driver_id', Auth::id())
        ->findOrFail($bookingId);

    if (! app(BookingStatusResolver::class)->canBeCancelledByDriver($booking)) {
        abort(403);
    }

    $this->selectedBookingId = $bookingId;
    $this->cancelReason = '';
    $this->showCancelModal = true;
};

$confirmCancel = function (): void {
    $booking = $this->selectedBooking;
    if (! $booking) {
        return;
    }

    if (! app(BookingStatusResolver::class)->canBeCancelledByDriver($booking)) {
        abort(403);
    }

    if (app(BookingStatusResolver::class)->requiresCancellationReason($booking)) {
        $this->validate(
            ['cancelReason' => 'required|string|min:3'],
            ['cancelReason.required' => 'Bitte geben Sie eine Begründung an.'],
        );
    }

    app(BookingService::class)->cancel($booking, $this->cancelReason ?: null, Auth::user());
    $this->showCancelModal = false;
    $this->cancelReason = '';
};

$openReschedule = function (int $bookingId): void {
    $booking = Booking::query()
        ->with(['vehicle', 'handout.returnRecord', 'logbookEntry'])
        ->where('driver_id', Auth::id())
        ->findOrFail($bookingId);

    if (! app(BookingStatusResolver::class)->canBeRescheduled($booking)) {
        abort(403);
    }

    $this->authorize('update', $booking);
    $this->dispatch('open-booking-reschedule', bookingId: $bookingId);
};

on(['fuhrpark-booking-rescheduled' => function () {
    unset($this->bookings);
}]);

?>
<div>
<x-intranet-app-fuhrpark::fuhrpark-layout heading="Meine Buchungen" subheading="Übersicht Ihrer Fahrzeugbuchungen" icon="clipboard-document-list">
    <div class="glass-card sticky top-3 z-20 flex flex-wrap gap-1.5 p-3" style="--glass-opacity: 0.92">
        <x-intranet-app-fuhrpark::pill wire:click="$set('filter', 'open')" :active="$filter === 'open'">Offen</x-intranet-app-fuhrpark::pill>
        <x-intranet-app-fuhrpark::pill wire:click="$set('filter', 'all')" :active="$filter === 'all'">Alle</x-intranet-app-fuhrpark::pill>
    </div>

    @if ($this->bookings->isEmpty())
        <x-intranet-app-fuhrpark::empty icon="clipboard-document-list" title="Keine Buchungen">
            {{ $filter === 'open' ? 'Sie haben derzeit keine offenen Buchungen.' : 'Es liegen keine Buchungen vor.' }}
        </x-intranet-app-fuhrpark::empty>
    @else
    <x-intranet-app-fuhrpark::section icon="truck" title="Buchungen" description="Zeitraum, Zweck und nächste Schritte">
    <flux:table>
        <flux:table.columns>
            <flux:table.column>Fahrzeug</flux:table.column>
            <flux:table.column>Zeitraum</flux:table.column>
            <flux:table.column>Zweck</flux:table.column>
            <flux:table.column>Status</flux:table.column>
            <flux:table.column></flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @foreach($this->bookings as $booking)
                @php $status = app(BookingStatusResolver::class)->resolve($booking); @endphp
                <flux:table.row>
                    <flux:table.cell>{{ $booking->vehicle->license_plate }}</flux:table.cell>
                    <flux:table.cell>{{ $booking->starts_at->format('d.m.Y H:i') }} – {{ $booking->ends_at->format('d.m.Y H:i') }}</flux:table.cell>
                    <flux:table.cell>{{ $booking->description }}</flux:table.cell>
                    <flux:table.cell>{{ $status->label() }}</flux:table.cell>
                    <flux:table.cell class="flex flex-wrap gap-2">
                        @if($status === BookingStatus::Returned)
                            <flux:button size="sm" wire:click="openLogbook({{ $booking->id }})">Fahrtenbuch erfassen</flux:button>
                        @endif
                        @if($booking->logbookEntry)
                            @can('viewLogbook', $booking)
                                <flux:button size="sm" variant="ghost" wire:click="openViewLogbook({{ $booking->id }})">Fahrtenbuch anzeigen</flux:button>
                            @endcan
                        @endif
                        @if(app(BookingStatusResolver::class)->canBeCancelledByDriver($booking))
                            <flux:button size="sm" variant="danger" wire:click="openCancel({{ $booking->id }})">Löschen</flux:button>
                        @endif
                        @if (app(BookingStatusResolver::class)->canBeRescheduled($booking))
                            @can('update', $booking)
                                <flux:button size="sm" wire:click="openReschedule({{ $booking->id }})">Umbuchen</flux:button>
                            @endcan
                        @endif
                    </flux:table.cell>
                </flux:table.row>
            @endforeach
            </flux:table.rows>
    </flux:table>
    </x-intranet-app-fuhrpark::section>
    @endif

    <flux:modal wire:model="showLogbookModal" class="md:w-lg">
        <flux:heading size="lg" class="text-[#073070] dark:text-white">Fahrtenbucheintrag</flux:heading>
        <div class="mt-2 divide-y divide-[#d0e3f9] dark:divide-white/10">
            @if ($this->selectedBooking)
                <x-intranet-app-fuhrpark::row label="KM Anfang">
                    {{ $this->selectedBooking->km_start === null ? '–' : number_format((int) $this->selectedBooking->km_start, 0, ',', '.') }}
                </x-intranet-app-fuhrpark::row>
                <x-intranet-app-fuhrpark::row label="KM Ende">
                    {{ $this->selectedBooking->km_end === null ? '–' : number_format((int) $this->selectedBooking->km_end, 0, ',', '.') }}
                </x-intranet-app-fuhrpark::row>
                <x-intranet-app-fuhrpark::row label="KM gefahren">
                    @if ($this->selectedBooking->km_start !== null && $this->selectedBooking->km_end !== null)
                        {{ number_format((int) $this->selectedBooking->km_end - (int) $this->selectedBooking->km_start, 0, ',', '.') }}
                    @else
                        –
                    @endif
                </x-intranet-app-fuhrpark::row>
            @endif
            <x-intranet-app-fuhrpark::row label="Route" wide>
                <flux:input wire:model="logbookRoute" />
            </x-intranet-app-fuhrpark::row>
            <x-intranet-app-fuhrpark::row label="KM Arbeitsfahrt">
                <flux:input wire:model="logbookKmCommute" type="number" />
            </x-intranet-app-fuhrpark::row>
            <x-intranet-app-fuhrpark::row label="KM Projektfahrt">
                <flux:input wire:model="logbookKmProject" type="number" />
            </x-intranet-app-fuhrpark::row>
            @if($logbookKmProject > 0)
                <x-intranet-app-fuhrpark::row label="Projekt">
                    <flux:select wire:model="logbookProjectId">
                        @foreach($this->projects as $project)
                            <flux:select.option value="{{ $project->id }}">{{ $project->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </x-intranet-app-fuhrpark::row>
            @endif
            <x-intranet-app-fuhrpark::row label="Getankt">
                <flux:checkbox wire:model="logbookFueled" />
            </x-intranet-app-fuhrpark::row>
            <x-intranet-app-fuhrpark::row label="Gereinigt">
                <flux:checkbox wire:model="logbookCleaned" />
            </x-intranet-app-fuhrpark::row>
        </div>
        <div class="mt-4 flex justify-end">
            <flux:button variant="primary" wire:click="saveLogbook">Speichern</flux:button>
        </div>
    </flux:modal>

    <flux:modal wire:model="showViewLogbookModal" class="md:w-lg">
        <flux:heading size="lg">Fahrtenbucheintrag</flux:heading>

        @if ($this->selectedLogbookEntry)
            <div class="mt-2 divide-y divide-[#d0e3f9] dark:divide-white/10">
                <x-intranet-app-fuhrpark::row label="Fahrzeug">{{ $this->selectedBooking?->vehicle->license_plate }}</x-intranet-app-fuhrpark::row>
                <x-intranet-app-fuhrpark::row label="Zeitraum">
                    {{ $this->selectedBooking?->starts_at->format('d.m.Y H:i') }}
                    –
                    {{ $this->selectedBooking?->ends_at->format('d.m.Y H:i') }}
                </x-intranet-app-fuhrpark::row>
                <x-intranet-app-fuhrpark::row label="Zweck" wide>{{ $this->selectedBooking?->description ?: '–' }}</x-intranet-app-fuhrpark::row>
                <x-intranet-app-fuhrpark::row label="Route">{{ $this->selectedLogbookEntry->route }}</x-intranet-app-fuhrpark::row>
                <x-intranet-app-fuhrpark::row label="KM Arbeitsfahrt">{{ $this->selectedLogbookEntry->km_commute }}</x-intranet-app-fuhrpark::row>
                <x-intranet-app-fuhrpark::row label="KM Projektfahrt">{{ $this->selectedLogbookEntry->km_project }}</x-intranet-app-fuhrpark::row>
                @if ($this->selectedLogbookEntry->project)
                    <x-intranet-app-fuhrpark::row label="Projekt">{{ $this->selectedLogbookEntry->project->name }}</x-intranet-app-fuhrpark::row>
                @endif
                <x-intranet-app-fuhrpark::row label="KM Stand">
                    {{ $this->selectedBooking?->km_start === null ? '–' : number_format((int) $this->selectedBooking->km_start, 0, ',', '.') }}
                    →
                    {{ $this->selectedBooking?->km_end === null ? '–' : number_format((int) $this->selectedBooking->km_end, 0, ',', '.') }}
                </x-intranet-app-fuhrpark::row>
                <x-intranet-app-fuhrpark::row label="KM gefahren">
                    @if ($this->selectedBooking?->km_start !== null && $this->selectedBooking?->km_end !== null)
                        {{ number_format((int) $this->selectedBooking->km_end - (int) $this->selectedBooking->km_start, 0, ',', '.') }}
                    @else
                        –
                    @endif
                </x-intranet-app-fuhrpark::row>
                <x-intranet-app-fuhrpark::row label="Getankt">{{ $this->selectedLogbookEntry->fueled ? 'Ja' : 'Nein' }}</x-intranet-app-fuhrpark::row>
                <x-intranet-app-fuhrpark::row label="Gereinigt">{{ $this->selectedLogbookEntry->cleaned ? 'Ja' : 'Nein' }}</x-intranet-app-fuhrpark::row>
                @if ($this->selectedLogbookEntry->note)
                    <x-intranet-app-fuhrpark::row label="Notiz" wide>{{ $this->selectedLogbookEntry->note }}</x-intranet-app-fuhrpark::row>
                @endif
            </div>
        @endif
    </flux:modal>

    <flux:modal wire:model="showCancelModal" class="md:w-lg">
        <flux:heading size="lg">Buchung löschen</flux:heading>

        @if ($this->cancelRequiresReason)
            <p class="mt-2 text-sm text-slate-600 dark:text-white/70">
                Die Buchung ist überfällig. Bitte geben Sie eine Begründung an. Die Fuhrpark-Administration wird informiert.
            </p>
            <div class="mt-4">
                <x-intranet-app-fuhrpark::row label="Begründung" wide>
                    <flux:textarea wire:model="cancelReason" />
                </x-intranet-app-fuhrpark::row>
            </div>
        @else
            <flux:text class="mt-4">
                Möchten Sie die Buchung wirklich löschen?
            </flux:text>
        @endif

        <flux:button class="mt-4" variant="danger" wire:click="confirmCancel">Löschen bestätigen</flux:button>
    </flux:modal>

    <livewire:intranet-app-fuhrpark::booking-reschedule />
</x-intranet-app-fuhrpark::fuhrpark-layout>
</div>
