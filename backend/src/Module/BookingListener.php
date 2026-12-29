<?php

declare(strict_types=1);

namespace App\Module;

use App\Booking\Booking;
use App\Booking\BookingAction;
use App\Booking\BookingSaved;
use App\Booking\BookingsDeleted;
use App\Booking\BookingsModerated;
use App\Booking\DeletionCause;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/** Annonce les réservations aux modules actifs. */
final readonly class BookingListener
{
    public function __construct(private Modules $modules, private LoggerInterface $logger)
    {
    }

    #[AsEventListener]
    public function onSaved(BookingSaved $event): void
    {
        $this->tell([$event->booking], BookingAction::Created === $event->action ? BookingChange::Created : BookingChange::Changed);
    }

    #[AsEventListener]
    public function onDeleted(BookingsDeleted $event): void
    {
        // La série qui les remplace est annoncée comme modifiée
        if (DeletionCause::Replaced !== $event->cause) {
            $this->tell($event->bookings, BookingChange::Deleted);
        }
    }

    #[AsEventListener]
    public function onModerated(BookingsModerated $event): void
    {
        $this->tell($event->bookings, $event->isAccepted ? BookingChange::Accepted : BookingChange::Refused);
    }

    /** @param list<Booking> $bookings */
    private function tell(array $bookings, BookingChange $change): void
    {
        $observers = $this->modules->active(ObservesBookings::class);
        $told = [];
        foreach ([] === $observers ? [] : $bookings as $booking) {
            $series = $booking->seriesId();
            if (null !== $series && \in_array($series, $told, true)) {
                continue;
            }
            $told[] = $series;
            foreach ($observers as $module) {
                try {
                    $module->onBookingChange($booking, $change);
                } catch (\Throwable $error) {
                    $this->logger->error('Un module a échoué après une réservation.', ['module' => $module->id(), 'exception' => $error]);
                }
            }
        }
    }
}
