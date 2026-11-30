<?php

declare(strict_types=1);

namespace Hwkdo\IntranetAppFuhrpark\Notifications;

use Hwkdo\IntranetAppBase\Notifications\IntranetNotification;
use Hwkdo\IntranetAppFuhrpark\IntranetAppFuhrpark;
use Hwkdo\IntranetAppFuhrpark\Models\Booking;
use Illuminate\Notifications\Messages\MailMessage;

class BookingCancelledNotification extends IntranetNotification
{
    public function __construct(
        public readonly Booking $booking,
    ) {
        parent::__construct();
    }

    public function typeKey(): string
    {
        return 'fuhrpark.booking_cancelled';
    }

    public function toMail(object $notifiable): MailMessage
    {
        $plate = $this->licensePlate();
        $start = $this->booking->starts_at?->format('d.m.Y H:i') ?? '–';

        return (new MailMessage)
            ->subject('Fuhrpark | Buchung gelöscht')
            ->line('Ihre Buchung für **'.$plate.'** ('.$start.') wurde gelöscht.')
            ->action('Fuhrpark öffnen', route('apps.fuhrpark.index'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $plate = $this->licensePlate();
        $start = $this->booking->starts_at?->format('d.m.Y H:i') ?? '–';

        return $this->inboxPayload(
            title: 'Fuhrpark-Buchung gelöscht',
            body: 'Ihre Buchung für '.$plate.' ('.$start.') wurde gelöscht.',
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
