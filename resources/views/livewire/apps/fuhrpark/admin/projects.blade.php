<?php

use Hwkdo\IntranetAppFuhrpark\Models\Project;
use function Livewire\Volt\{computed, state};

state([
    'showModal' => false,
    'editingId' => null,
    'name' => '',
    'active' => true,
]);

$projects = computed(fn () => Project::query()->orderBy('name')->get());

$save = function (): void {
    $this->validate(['name' => 'required|string|max:150']);

    Project::query()->updateOrCreate(
        ['id' => $this->editingId],
        ['name' => $this->name, 'active' => (bool) $this->active],
    );

    $this->showModal = false;
};

$openCreate = function (): void {
    $this->reset(['editingId', 'name', 'active']);
    $this->active = true;
    $this->showModal = true;
};

$openEdit = function (int $id): void {
    $project = Project::query()->findOrFail($id);
    $this->editingId = $id;
    $this->name = $project->name;
    $this->active = $project->active;
    $this->showModal = true;
};

?>

<div>
    <x-intranet-app-fuhrpark::section icon="folder" title="Projekte" description="Projektfahrten im Fahrtenbuch">
        <x-slot:actions>
            <flux:button wire:click="openCreate" variant="primary" size="sm">Neues Projekt</flux:button>
        </x-slot:actions>

    @if ($this->projects->isEmpty())
        <div class="p-5">
            <x-intranet-app-fuhrpark::empty icon="folder" title="Keine Projekte">
                Legen Sie das erste Projekt an.
            </x-intranet-app-fuhrpark::empty>
        </div>
    @else
    <flux:table>
        <flux:table.columns>
            <flux:table.column>Name</flux:table.column>
            <flux:table.column>Aktiv</flux:table.column>
            <flux:table.column></flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @foreach($this->projects as $project)
                <flux:table.row>
                    <flux:table.cell>{{ $project->name }}</flux:table.cell>
                    <flux:table.cell>{{ $project->active ? 'Ja' : 'Nein' }}</flux:table.cell>
                    <flux:table.cell>
                        <flux:button size="sm" wire:click="openEdit({{ $project->id }})">Bearbeiten</flux:button>
                    </flux:table.cell>
                </flux:table.row>
            @endforeach
        </flux:table.rows>
    </flux:table>
    @endif
    </x-intranet-app-fuhrpark::section>

    <flux:modal wire:model="showModal" class="md:w-xl">
        <flux:heading size="lg" class="text-[#073070] dark:text-white">Projekt</flux:heading>
        <div class="mt-2 divide-y divide-[#d0e3f9] dark:divide-white/10">
            <x-intranet-app-fuhrpark::row label="Name">
                <flux:input wire:model="name" />
            </x-intranet-app-fuhrpark::row>
            <x-intranet-app-fuhrpark::row label="Aktiv">
                <flux:checkbox wire:model.boolean="active" />
            </x-intranet-app-fuhrpark::row>
        </div>
        <div class="mt-4 flex justify-end">
            <flux:button variant="primary" wire:click="save">Speichern</flux:button>
        </div>
    </flux:modal>
</div>
