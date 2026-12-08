<div>
    <x-intranet-app-fuhrpark::fuhrpark-layout heading="Kalender" subheading="Fahrzeuge buchen" icon="calendar">
        <div wire:ignore class="glass-card fuhrpark-calendar-shell overflow-hidden p-3 sm:p-5">
            <div id="fuhrpark-calendar"></div>
        </div>
    </x-intranet-app-fuhrpark::fuhrpark-layout>

    <style>
        #fuhrpark-calendar.fc {
            --fc-border-color: transparent;
            --fc-page-bg-color: transparent;
            --fc-neutral-bg-color: transparent;
            --fc-today-bg-color: transparent;
            --fc-event-border-color: transparent;
            --fc-now-indicator-color: #073070;
        }

        #fuhrpark-calendar.fc .fc-toolbar.fc-header-toolbar {
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1rem;
        }

        #fuhrpark-calendar.fc .fc-toolbar-title {
            font-size: 1.35rem;
            font-weight: 650;
            letter-spacing: -0.02em;
            color: #073070;
        }

        #fuhrpark-calendar.fc .fc-button-group {
            display: inline-flex;
            gap: 0.375rem;
        }

        #fuhrpark-calendar.fc .fc-button {
            border: 0 !important;
            border-radius: 999px !important;
            margin: 0 !important;
            background: rgb(255 255 255 / 0.82) !important;
            color: #073070 !important;
            box-shadow: inset 0 0 0 1px #d0e3f9 !important;
            font-size: 0.75rem;
            font-weight: 650;
            line-height: 1;
            padding: 0.55rem 0.9rem;
            text-transform: none;
        }

        #fuhrpark-calendar.fc .fc-button:hover,
        #fuhrpark-calendar.fc .fc-button:focus {
            background: rgb(208 227 249 / 0.9) !important;
            box-shadow: inset 0 0 0 1px #d0e3f9 !important;
        }

        #fuhrpark-calendar.fc .fc-button:disabled {
            opacity: 0.45;
        }

        #fuhrpark-calendar.fc .fc-prev-button,
        #fuhrpark-calendar.fc .fc-next-button {
            width: 2.15rem;
            padding-inline: 0;
        }

        #fuhrpark-calendar.fc .fc-icon {
            font-size: 1rem;
        }

        #fuhrpark-calendar.fc .fc-scrollgrid,
        #fuhrpark-calendar.fc .fc-scrollgrid-section > td,
        #fuhrpark-calendar.fc .fc-scrollgrid-section > th,
        #fuhrpark-calendar.fc .fc-scrollgrid td,
        #fuhrpark-calendar.fc .fc-scrollgrid th {
            border: 0 !important;
            background: transparent !important;
        }

        #fuhrpark-calendar.fc .fc-col-header-cell-cushion {
            padding: 0.35rem 0 0.85rem;
            color: #456494;
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.16em;
            text-decoration: none;
            text-transform: uppercase;
        }

        #fuhrpark-calendar.fc .fc-daygrid-day-frame {
            min-height: 7.25rem;
            border-radius: 1rem;
            background: rgb(255 255 255 / 0.62);
            box-shadow: inset 0 0 0 1px rgb(208 227 249 / 0.9);
        }

        #fuhrpark-calendar.fc .fc-daygrid-day {
            padding: 0.28rem;
        }

        #fuhrpark-calendar.fc .fc-day-other .fc-daygrid-day-frame {
            background: rgb(255 255 255 / 0.28);
            box-shadow: none;
        }

        #fuhrpark-calendar.fc .fc-day-past .fc-daygrid-day-frame {
            background: rgb(255 255 255 / 0.34);
        }

        #fuhrpark-calendar.fc .fc-day-today .fc-daygrid-day-frame {
            background: rgb(208 227 249 / 0.55);
            box-shadow: inset 0 0 0 1px #a0c7f2;
        }

        #fuhrpark-calendar.fc .fc-daygrid-day-top {
            flex-direction: row;
            padding: 0.45rem 0.45rem 0;
        }

        #fuhrpark-calendar.fc .fc-daygrid-day-number {
            display: inline-grid;
            width: 1.7rem;
            height: 1.7rem;
            place-items: center;
            border-radius: 999px;
            color: #073070;
            font-size: 0.78rem;
            font-weight: 700;
            text-decoration: none;
        }

        #fuhrpark-calendar.fc .fc-day-today .fc-daygrid-day-number {
            background: #073070;
            color: #fff;
            box-shadow: 0 6px 14px rgb(7 48 112 / 0.28);
        }

        #fuhrpark-calendar.fc .fc-day-future,
        #fuhrpark-calendar.fc .fc-day-today {
            cursor: pointer;
        }

        #fuhrpark-calendar.fc .fc-daygrid-day-events {
            margin: 0 0.35rem 0.4rem;
        }

        #fuhrpark-calendar.fc .fc-daygrid-event {
            margin-top: 0.28rem;
            border: 0 !important;
            border-radius: 999px;
            padding: 0.12rem 0.45rem;
            font-size: 0.68rem;
            font-weight: 650;
            line-height: 1.35;
        }

        #fuhrpark-calendar.fc .fc-event-time {
            font-weight: 750;
        }

        #fuhrpark-calendar.fc .fc-daygrid-event-dot {
            display: none;
        }

        #fuhrpark-calendar.fc .fc-more-link {
            display: inline-flex;
            margin-top: 0.25rem;
            border-radius: 999px;
            background: rgb(255 255 255 / 0.8);
            padding: 0.1rem 0.45rem;
            color: #073070;
            font-size: 0.68rem;
            font-weight: 700;
            box-shadow: inset 0 0 0 1px #d0e3f9;
        }

        #fuhrpark-calendar.fc .fc-popover {
            overflow: hidden;
            border: 0;
            border-radius: 1rem;
            background: rgb(255 255 255 / 0.96);
            box-shadow: 0 18px 40px rgb(4 33 78 / 0.18);
        }

        #fuhrpark-calendar.fc .fc-popover-header {
            background: #073070;
            color: #fff;
            padding: 0.55rem 0.75rem;
        }

        #fuhrpark-calendar.fc .fc-popover-close {
            color: #fff;
            opacity: 0.85;
        }

        .fuhrpark-calendar-event--own {
            background-color: #073070 !important;
            color: #fff !important;
        }

        .fuhrpark-calendar-event--other {
            background-color: #a0c7f2 !important;
            color: #04214e !important;
        }

        .fuhrpark-calendar-event--lock {
            background-color: #dc2626 !important;
            color: #fff !important;
        }

        .fuhrpark-calendar-event--own .fc-event-title,
        .fuhrpark-calendar-event--own .fc-event-time,
        .fuhrpark-calendar-event--lock .fc-event-title,
        .fuhrpark-calendar-event--lock .fc-event-time {
            color: #fff !important;
        }

        .dark #fuhrpark-calendar.fc .fc-toolbar-title,
        .dark #fuhrpark-calendar.fc .fc-daygrid-day-number,
        .dark #fuhrpark-calendar.fc .fc-button {
            color: #fff !important;
        }

        .dark #fuhrpark-calendar.fc .fc-button {
            background: rgb(255 255 255 / 0.08) !important;
            box-shadow: inset 0 0 0 1px rgb(255 255 255 / 0.14) !important;
        }

        .dark #fuhrpark-calendar.fc .fc-col-header-cell-cushion {
            color: #d0e3f9;
        }

        .dark #fuhrpark-calendar.fc .fc-daygrid-day-frame {
            background: rgb(255 255 255 / 0.06);
            box-shadow: inset 0 0 0 1px rgb(255 255 255 / 0.08);
        }

        .dark #fuhrpark-calendar.fc .fc-day-today .fc-daygrid-day-frame {
            background: rgb(69 100 148 / 0.45);
            box-shadow: inset 0 0 0 1px rgb(160 199 242 / 0.45);
        }

        .dark #fuhrpark-calendar.fc .fc-day-today .fc-daygrid-day-number {
            background: #d0e3f9;
            color: #04214e !important;
        }

        .dark .fuhrpark-calendar-event--own {
            background-color: #456494 !important;
        }

        .dark .fuhrpark-calendar-event--other {
            background-color: rgb(160 199 242 / 0.9) !important;
            color: #04214e !important;
        }
    </style>

    <flux:modal wire:model.self="showBookModal" class="md:w-lg">
        <flux:heading size="lg" class="text-[#073070] dark:text-white">Fahrzeug buchen</flux:heading>
        <div class="mt-2 divide-y divide-[#d0e3f9] dark:divide-white/10">
            <x-intranet-app-fuhrpark::row label="Von" wide>
                <div class="grid grid-cols-2 gap-2">
                    <flux:input wire:model.live="bookStartDate" type="date" />
                    <flux:input wire:model.live="bookStartTime" type="time" />
                </div>
            </x-intranet-app-fuhrpark::row>
            <x-intranet-app-fuhrpark::row label="Bis" wide>
                <div class="grid grid-cols-2 gap-2">
                    <flux:input wire:model.live="bookEndDate" type="date" />
                    <flux:input wire:model.live="bookEndTime" type="time" />
                </div>
            </x-intranet-app-fuhrpark::row>
            <x-intranet-app-fuhrpark::row label="Fahrzeugstandort" wide>
                <flux:select
                    wire:model.live="bookStandortId"
                    variant="listbox"
                    searchable
                    placeholder="Fahrzeugstandort wählen…"
                >
                    @foreach ($this->bookVehicleStandortOptions as $standort)
                        <flux:select.option :value="$standort->id">{{ $standort->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </x-intranet-app-fuhrpark::row>
            <x-intranet-app-fuhrpark::row label="Fahrzeugkategorie" wide>
                <flux:select wire:model.live="bookCategoryId" variant="listbox" placeholder="Kategorie wählen">
                    @foreach ($this->bookCategoryOptions as $option)
                        <flux:select.option
                            :value="$option->category->id"
                            :disabled="! $option->isAvailable"
                        >
                            {{ $option->label() }}
                        </flux:select.option>
                    @endforeach
                </flux:select>
            </x-intranet-app-fuhrpark::row>
            @if ($this->bookRequiresElectricRoute)
                <x-intranet-app-fuhrpark::row label="Strecke in km" description="Tragen Sie bitte die Gesamt-km Ihrer geplanten Route ein." wide>
                    <flux:input wire:model.live="bookElectricRouteKm" type="number" min="1" required />
                </x-intranet-app-fuhrpark::row>
            @endif
            @if ($this->canShowBookForm())
                <x-intranet-app-fuhrpark::row label="Fahrer" wide>
                    <flux:select wire:model.live="bookDriverId" variant="listbox" placeholder="Fahrer wählen">
                        @foreach ($this->bookDriverOptions as $driver)
                            <flux:select.option :value="$driver->id">
                                {{ trim($driver->nachname.', '.$driver->vorname) }}
                            </flux:select.option>
                        @endforeach
                    </flux:select>
                </x-intranet-app-fuhrpark::row>
                <x-intranet-app-fuhrpark::row label="Zweck" wide>
                    <flux:input wire:model.live="bookDescription" />
                </x-intranet-app-fuhrpark::row>
                <x-intranet-app-fuhrpark::row label="Arbeitsfahrt">
                    <flux:checkbox wire:model="bookIsCommute" />
                </x-intranet-app-fuhrpark::row>
                <x-intranet-app-fuhrpark::row label="Kalendereintrag">
                    <flux:checkbox wire:model="bookSyncToCalendar" />
                </x-intranet-app-fuhrpark::row>
            @endif
        </div>

        <div class="mt-4 space-y-3">
            @if ($this->bookRequiresElectricRoute && $this->electricRouteExceedsCategoryRange)
                <x-intranet-app-fuhrpark::note icon="exclamation-triangle" title="Reichweite reicht nicht">
                    Die Reichweite dieser Fahrzeugkategorie beträgt {{ $this->selectedBookCategory?->averageElectricRangeKm() }} km und reicht somit für die voraussichtliche Strecke nicht aus.
                </x-intranet-app-fuhrpark::note>
                @if (! $bookElectricRangeAcknowledged)
                    <flux:button wire:click="acknowledgeElectricRangeLimit" class="h-auto! whitespace-normal py-3">
                        <span class="block text-center leading-snug">
                            Ich bin mir der Reichweitenbeschränkung bewusst und möchte<br>
                            trotzdem das Fahrzeug buchen
                        </span>
                    </flux:button>
                @endif
            @endif

            @if (! $bookStandortId)
                <x-intranet-app-fuhrpark::note icon="map-pin">Bitte einen Fahrzeugstandort wählen.</x-intranet-app-fuhrpark::note>
            @elseif ($this->hasValidBookPeriod() && ! $this->hasAvailableBookCategory())
                <x-intranet-app-fuhrpark::empty icon="truck" title="Keine Kategorie verfügbar">
                    Im gewählten Zeitraum ist keine Fahrzeugkategorie frei.
                </x-intranet-app-fuhrpark::empty>
            @endif

            @if ($bookCategoryId && $this->bookCategoryRequiresLicense && ! $this->bookingDriverMeetsLicenseRequirement)
                <x-intranet-app-fuhrpark::note icon="identification" title="Führerschein fehlt">
                    @if ($this->isBookingForSelf)
                        Sie können ohne gültigen Führerschein keine Fahrzeuge in dieser Kategorie für sich selbst buchen. Wählen Sie eine andere Kategorie, einen anderen Fahrer oder wenden Sie sich an die Personalabteilung.
                    @else
                        Der gewählte Fahrer hat keinen gültigen Führerschein für diese Kategorie.
                    @endif
                </x-intranet-app-fuhrpark::note>
            @endif

            @if ($message = $this->bookingFormMessage())
                <x-intranet-app-fuhrpark::note icon="exclamation-triangle" title="Buchung nicht möglich">
                    {{ $message }}
                </x-intranet-app-fuhrpark::note>
            @endif

            @if ($this->canShowBookForm() && $this->canSubmitBooking())
                <div class="flex justify-end">
                    <flux:button
                        variant="primary"
                        wire:click="createBooking"
                        :disabled="$this->bookRequiresElectricRoute && ! $bookElectricRouteKm"
                    >
                        Buchen
                    </flux:button>
                </div>
            @endif
        </div>
    </flux:modal>

    <flux:modal wire:model.self="showDetailModal" class="md:w-lg">
        @if ($this->selectedBooking)
            <flux:heading size="lg" class="text-[#073070] dark:text-white">{{ $this->selectedBooking->vehicle->license_plate }}</flux:heading>
            <div class="mt-2 divide-y divide-[#d0e3f9] dark:divide-white/10">
                <x-intranet-app-fuhrpark::row label="Zweck" wide>{{ $this->selectedBooking->description }}</x-intranet-app-fuhrpark::row>
                <x-intranet-app-fuhrpark::row label="Zeitraum">
                    @if ($this->selectedBooking->starts_at->isSameDay($this->selectedBooking->ends_at))
                        {{ $this->selectedBooking->starts_at->format('d.m.Y H:i') }} – {{ $this->selectedBooking->ends_at->format('H:i') }}
                    @else
                        {{ $this->selectedBooking->starts_at->format('d.m.Y H:i') }} – {{ $this->selectedBooking->ends_at->format('d.m.Y H:i') }}
                    @endif
                </x-intranet-app-fuhrpark::row>
                <x-intranet-app-fuhrpark::row label="Fahrer">{{ $this->selectedBooking->driver->name ?? '-' }}</x-intranet-app-fuhrpark::row>
            </div>
            <div class="mt-4 flex gap-2">
                @if ($this->canRescheduleSelectedBooking)
                    @can('update', $this->selectedBooking)
                        <flux:button wire:click="startReschedule">Umbuchen</flux:button>
                    @endcan
                @endif
                @if ($this->canCancelSelectedBooking)
                    <flux:button variant="danger" wire:click="openCancelModal">Löschen</flux:button>
                @endif
            </div>
        @endif
    </flux:modal>

    <flux:modal wire:model.self="showCancelModal" class="md:w-lg">
        <flux:heading size="lg" class="text-[#073070] dark:text-white">Buchung löschen</flux:heading>

        @if ($this->cancelRequiresReason)
            <div class="mt-4">
                <x-intranet-app-fuhrpark::note icon="exclamation-triangle" title="Überfällige Buchung">
                    Bitte geben Sie eine Begründung an. Die Fuhrpark-Administration wird informiert.
                </x-intranet-app-fuhrpark::note>
            </div>
            <div class="mt-2 divide-y divide-[#d0e3f9] dark:divide-white/10">
                <x-intranet-app-fuhrpark::row label="Begründung" wide>
                    <flux:textarea wire:model="cancelReason" />
                </x-intranet-app-fuhrpark::row>
            </div>
        @else
            <p class="mt-4 text-sm text-slate-600 dark:text-white/70">
                Möchten Sie die Buchung wirklich löschen?
            </p>
        @endif

        <div class="mt-4 flex justify-end">
            <flux:button variant="danger" wire:click="confirmCancelBooking">Löschen bestätigen</flux:button>
        </div>
    </flux:modal>

    <livewire:intranet-app-fuhrpark::booking-reschedule />

    @assets
        <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
    @endassets

    @script
        <script>
            let fuhrparkCalendar = null;

            function initFuhrparkCalendar() {
                const calendarEl = document.getElementById('fuhrpark-calendar');

                if (! calendarEl) {
                    setTimeout(initFuhrparkCalendar, 50);

                    return;
                }

                if (calendarEl.dataset.initialized === '1') {
                    return;
                }

                if (typeof FullCalendar === 'undefined') {
                    setTimeout(initFuhrparkCalendar, 50);

                    return;
                }

                calendarEl.dataset.initialized = '1';

                fuhrparkCalendar = new FullCalendar.Calendar(calendarEl, {
                    initialView: 'dayGridMonth',
                    locale: 'de',
                    firstDay: 1,
                    height: 'auto',
                    hiddenDays: [0, 6],
                    fixedWeekCount: false,
                    dayMaxEvents: 8,
                    eventDisplay: 'block',
                    displayEventTime: true,
                    eventTimeFormat: { hour: '2-digit', minute: '2-digit', hour12: false },
                    headerToolbar: {
                        start: 'title',
                        center: '',
                        end: 'today prev,next',
                    },
                    buttonText: {
                        today: 'Heute',
                    },
                    moreLinkText: (count) => `+${count} weitere`,
                    dayHeaderFormat: { weekday: 'short' },
                    titleFormat: { year: 'numeric', month: 'long' },
                    events: (info) => $wire.calendarEvents(info.startStr, info.endStr),
                    dateClick: (info) => {
                        const today = new Date();
                        today.setHours(0, 0, 0, 0);
                        const clicked = new Date(info.dateStr + 'T00:00:00');

                        if (clicked < today) {
                            return;
                        }

                        $wire.openBookModal(info.dateStr);
                    },
                    eventClick: (info) => {
                        info.jsEvent.preventDefault();
                        $wire.openDetailModal(parseInt(info.event.id, 10));
                    },
                });

                fuhrparkCalendar.render();
            }

            initFuhrparkCalendar();

            $wire.on('fuhrpark-calendar-refresh', () => {
                fuhrparkCalendar?.refetchEvents();
            });
        </script>
    @endscript
</div>
