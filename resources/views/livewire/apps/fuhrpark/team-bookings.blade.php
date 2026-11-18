<?php

use Carbon\Carbon;
use Hwkdo\IntranetAppFuhrpark\Enums\BookingStatus;
use Hwkdo\IntranetAppFuhrpark\Models\Booking;
use Hwkdo\IntranetAppFuhrpark\Services\BookingStatusResolver;
use function Livewire\Volt\{computed, title};

title('Fuhrpark - Mein Team');

$teamMemberIds = computed(function () {
    $user = auth()->user();
    if (! ($user->ist_vorgesetzter ?? false)) {
        return collect();
    }

    $untergebene = method_exists($user, 'getUntergebene') ? $user->getUntergebene(true) : false;

    if ($untergebene === false) {
        return collect();
    }

    return $untergebene->pluck('id');
});

$bookings = computed(function () {
    $ids = $this->teamMemberIds;
    if ($ids->isEmpty()) {
        return collect();
    }

    return Booking::query()
        ->whereIn('driver_id', $ids)
        ->where('starts_at', '>=', now()->subMonth())
        ->with(['vehicle', 'driver'])
        ->orderByDesc('starts_at')
        ->limit(200)
        ->get()
        ->map(function (Booking $booking): array {
            return [
                'booking' => $booking,
                'status' => app(BookingStatusResolver::class)->resolve($booking),
            ];
        });
});

?>
<div>
<x-intranet-app-fuhrpark::fuhrpark-layout heading="Mein Team" subheading="Buchungen Ihrer Mitarbeitenden" icon="user-group">
    @if($this->teamMemberIds->isEmpty())
        <x-intranet-app-fuhrpark::empty icon="user-group" title="Kein Team">
            Keine Teammitglieder gefunden oder keine Vorgesetzten-Berechtigung.
        </x-intranet-app-fuhrpark::empty>
    @elseif($this->bookings->isEmpty())
        <x-intranet-app-fuhrpark::empty icon="clipboard-document-list" title="Keine Buchungen">
            Für Ihre Mitarbeitenden liegen im betrachteten Zeitraum keine Buchungen vor.
        </x-intranet-app-fuhrpark::empty>
    @else
        <x-intranet-app-fuhrpark::section icon="clipboard-document-list" title="Teambuchungen" description="Buchungen der Mitarbeitenden im letzten Monat">
        <flux:table>
            <flux:table.columns>
                <flux:table.column>Fahrer</flux:table.column>
                <flux:table.column>Fahrzeug</flux:table.column>
                <flux:table.column>Zeitraum</flux:table.column>
                <flux:table.column>Status</flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @foreach($this->bookings as $row)
                    <flux:table.row>
                        <flux:table.cell>{{ $row['booking']->driver->name ?? '-' }}</flux:table.cell>
                        <flux:table.cell>{{ $row['booking']->vehicle->license_plate }}</flux:table.cell>
                        <flux:table.cell>
                            {{ $row['booking']->starts_at->format('d.m.Y H:i') }} –
                            {{ $row['booking']->ends_at->format('d.m.Y H:i') }}
                        </flux:table.cell>
                        <flux:table.cell>{{ $row['status']->value }}</flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
        </x-intranet-app-fuhrpark::section>
    @endif
</x-intranet-app-fuhrpark::fuhrpark-layout>
</div>
