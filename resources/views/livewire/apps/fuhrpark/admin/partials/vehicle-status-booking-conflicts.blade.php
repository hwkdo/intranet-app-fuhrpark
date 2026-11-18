@props([
    'bookings',
    'vehicleId',
    'emptyMessage',
    'warningMessage',
])

@if ($bookings->isNotEmpty())
    <x-intranet-app-fuhrpark::note icon="exclamation-triangle">
        {{ $warningMessage }}
    </x-intranet-app-fuhrpark::note>

    <div class="space-y-3">
        @foreach ($bookings as $booking)
            @livewire(\Hwkdo\IntranetAppFuhrpark\Livewire\Admin\VehicleLockConflictReschedule::class, [
                'bookingId' => $booking->id,
                'excludeVehicleId' => $vehicleId,
            ], key('vehicle-status-conflict-'.$vehicleId.'-'.$booking->id))
        @endforeach
    </div>
@else
    <x-intranet-app-fuhrpark::empty icon="check-circle" :title="$emptyMessage" />
@endif
