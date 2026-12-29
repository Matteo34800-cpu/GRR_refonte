<?php

declare(strict_types=1);

namespace App\Calendar;

use App\Booking\BookingDeletion;
use App\Booking\BookingRepository;
use App\Booking\DeletionCause;
use App\Resource\RoomRepository;
use App\User\User;

/** Ferme des journées aux réservations. */
final readonly class ClosedDays
{
    public function __construct(private Calendars $calendars, private RoomRepository $rooms, private BookingRepository $bookings, private BookingDeletion $deletion)
    {
    }

    /**
     * Remplace les journées fermées entre deux dates. Les réservations des journées nouvellement fermées sont supprimées, sans prévenir personne.
     *
     * @param list<\DateTimeImmutable> $days compris entre ces dates
     */
    public function replace(\DateTimeImmutable $first, \DateTimeImmutable $last, array $days, User $user): void
    {
        $alreadyClosed = $this->calendars->daysOf(DayCalendar::Closed);
        $this->calendars->replace(DayCalendar::Closed, $first, $last, $days);

        $rooms = $this->rooms->findAll();
        $bookings = [];
        foreach ($days as $day) {
            if (!\in_array($day->format('Y-m-d'), $alreadyClosed, true)) {
                foreach ($this->bookings->between($rooms, $day->getTimestamp(), $day->modify('+1 day')->getTimestamp()) as $booking) {
                    // Une réservation peut s'étendre sur plusieurs journées
                    $bookings[$booking->id()] = $booking;
                }
            }
        }
        $this->deletion->remove(array_values($bookings), $user, DeletionCause::DayClosed);
    }
}
