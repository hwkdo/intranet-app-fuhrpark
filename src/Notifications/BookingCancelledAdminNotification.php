<?php

declare(strict_types=1);

namespace Hwkdo\IntranetAppFuhrpark\Notifications;

use Hwkdo\IntranetAppBase\Notifications\IntranetNotification;
use Hwkdo\IntranetAppFuhrpark\IntranetAppFuhrpark;
use Hwkdo\IntranetAppFuhrpark\Models\Booking;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Notifications\Messages\MailMessage;

class BookingCancelledAdminNotification extends IntranetNotification
{
    public function __construct(
        public readonly Booking $booking,
        public readonly string $reason,
        public readonly Authenticatable $cancelledBy,
    ) {
        parent::__construct();
    }

    public function typeKey(): string
    {
        return 'fuhrpark.booking_cancelled_admin';
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->booking->loadMissing(['vehicle', 'driver']);

        $start = $this->booking->starts_at?->format('d.m.Y H:i') ?? '–';
        $end = $this->booking->ends_at?->format('d.m.Y H:i') ?? '–';

        return (new MailMessage)
            ->subject('Fuhrpark | Nicht angetretene Fahrt – Buchung gelöscht')
            ->line('Ein Fahrer hat eine überfällige Buchung gelöscht. Das Fahrzeug war dadurch unnötig blockiert.')
            ->line('**Fahrzeug:** '.$this->licensePlate())
            ->line('**Fahrer:** '.($this->booking->driver?->name ?? '–'))
            ->line('**Geplanter Zeitraum:** '.$start.' – '.$end)
            ->line('**Begründung:** '.$this->reason)
            ->line('**Gelöscht von:** '.($this->cancelledBy->name ?? '–'))
            ->action('Fuhrpark öffnen', route('apps.fuhrpark.index'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return $this->inboxPayload(
            title: 'Nicht angetretene Fahrt gelöscht',
            body: $this->licensePlate().': '.$this->reason,
            url: route('apps.fuhrpark.index'),
            appIdentifier: IntranetAppFuhrpark::identifier(),
        );
    }

    private function licensePlate(): string
    {
        $this->booking->loadMissing('vehicle');

        $plate = trim((string) ($this->booking->vehicle?->license_plate ?? ''));

        return $plate !== '' ? $plate : 'unbekannt';
    }
}
