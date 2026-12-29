<?php

declare(strict_types=1);

namespace App\Booking\Editing;

use App\Access\UserAccess;
use App\Booking\BookingRules;
use App\Calendar\Calendars;
use App\Resource\Area;
use App\Resource\Room;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;

/** Vérifie qu'une réservation peut occuper ces heures, sans regarder les autres réservations. */
final readonly class PlaceChecks
{
    public function __construct(private BookingRules $rules, private Calendars $calendars, private Settings $settings)
    {
    }

    /** Jours et heures d'ouverture. */
    public function verifyOpening(TimeRange $range, Area $area): void
    {
        $firstDay = $range->start->setTime(0, 0);
        // Une fin à minuit appartient à la veille
        $lastMoment = $range->end->modify('-1 second');
        [$opening, $end] = [$this->settings->int('begin_bookings'), $this->settings->int('end_bookings')];
        if ($firstDay->getTimestamp() < $opening || $firstDay->getTimestamp() > $end) {
            $day = static fn (int $time): string => $firstDay->setTimestamp($time)->format('Y-m-d');
            throw new ApiProblem(422, 'nobookings', ['date' => $firstDay->format('Y-m-d'), 'first' => $day($opening), 'last' => $day($end)]);
        }
        if ($this->calendars->isClosed($firstDay, $area) || $this->calendars->isClosed($lastMoment, $area)) {
            throw new ApiProblem(422, 'error_begin_end_date');
        }
        if (!$area->usesPeriods()) {
            // La dernière ligne du planning commence à l'heure de fermeture
            $closing = $lastMoment->setTime($area->closingHour(), $area->closingMinutes(), $area->slotSeconds());
            if ($range->start < $firstDay->setTime($area->openingHour(), 0) || $range->end > $closing) {
                throw new ApiProblem(422, 'error_heure_debut_fin');
            }
        }
    }

    /**
     * Délais et durée maximale.
     *
     * @param bool $isChanged réservation déjà posée : elle peut avoir commencé, mais pas être finie
     */
    public function verifyDelays(TimeRange $range, Room $room, UserAccess $access, bool $isChanged): void
    {
        $start = $range->start->getTimestamp();
        $isPast = $isChanged
            ? $this->rules->endsInPast($access, $room, $range->end->getTimestamp())
            : $this->rules->isPast($access, $room, $start);
        $problem = match (true) {
            $isPast => 'booking_in_past',
            !$this->rules->isShortEnough($access, $room, $range->seconds()) => 'duree_max_resa_aera',
            !$this->rules->isSoonEnough($access, $room, $start) => 'error_delais_max_resa_room',
            !$this->rules->isLateEnough($access, $room, $start) => 'error_delais_min_resa_room',
            default => null,
        };
        if (null !== $problem) {
            throw new ApiProblem(422, $problem);
        }
    }

    /** Une réservation « sous réserve » doit être confirmée avant le jour où elle commence. */
    public function verifyConfirmation(TimeRange $range, Room $room, ?int $confirmBefore): void
    {
        if ($room->confirmationDays() > 0 && null !== $confirmBefore && $confirmBefore >= $range->start->setTime(0, 0)->getTimestamp()) {
            throw new ApiProblem(422, 'error_date_confirm_reservation');
        }
    }
}
