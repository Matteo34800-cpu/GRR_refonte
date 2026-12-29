<?php

declare(strict_types=1);

namespace App\Planning;

use App\Booking\Booking;
use App\Booking\BookingRepository;
use App\Booking\BookingRules;
use App\Resource\Area;
use App\Resource\PeriodNames;
use App\Resource\Room;
use App\Settings\Settings;

/**
 * Réservations de chaque ressource, jour par jour, sans grille horaire.
 * Sert à tous les plannings de semaine, de mois et d'année qui listent les réservations dans la case du jour.
 */
final readonly class BookingListPlanning
{
    public function __construct(
        private BookingRepository $bookings,
        private BookingsContextLoader $contextLoader,
        private BookingPresenter $bookingPresenter,
        private DayPresenter $dayPresenter,
        private RoomPresenter $roomPresenter,
        private PeriodNames $periodNames,
        private BookingRules $rules,
        private Settings $settings,
    ) {
    }

    /** @return array<string, mixed> */
    public function build(PlanningSelection $selection, Period $period): array
    {
        $area = $selection->area;
        $bookings = $this->bookings->between($selection->rooms, $period->start(), $period->end());
        $context = $this->contextLoader->load($bookings, $area, $selection->user);
        $periods = $this->periodNames->of($area);
        $days = $period->displayedDays($area);
        $dayDetails = array_map(fn (\DateTimeImmutable $day): array => $this->dayPresenter->present($day, $area), $days);
        $rooms = $this->roomPresenter->presentAll($selection);
        $byRoom = [];
        foreach ($bookings as $booking) {
            $byRoom[$booking->room()->id()][] = $booking;
        }

        return [
            'area' => ['id' => $area->id(), 'name' => $area->name()],
            'usesPeriods' => $area->usesPeriods(),
            'maxBookingsPerDay' => $this->settings->int('max_resa_affiche', 11),
            'days' => $dayDetails,
            'rooms' => array_map(function (Room $room) use ($rooms, $byRoom, $days, $dayDetails, $periods, $context, $selection): array {
                $canBook = $this->rules->canBook($selection->user, $selection->access, $room);
                $cells = [];
                foreach ($days as $index => $day) {
                    $cells[] = $dayDetails[$index]['isClosed']
                        ? ['bookings' => [], 'isBookable' => false]
                        : $this->cell($room, $day, $byRoom[$room->id()] ?? [], $periods, $context, $selection, $canBook);
                }

                return [...$rooms[$room->id()], 'days' => $cells];
            }, $selection->rooms),
        ];
    }

    /**
     * @param list<Booking> $bookings
     * @param list<string>  $periods
     *
     * @return array{bookings: list<array<string, mixed>>, isBookable: bool}
     */
    private function cell(Room $room, \DateTimeImmutable $day, array $bookings, array $periods, BookingsContext $context, PlanningSelection $selection, bool $canBook): array
    {
        $start = $day->getTimestamp();
        $end = $day->modify('+1 day')->getTimestamp();
        $ofDay = array_values(array_filter($bookings, static fn (Booking $booking): bool => $booking->start() < $end && $booking->end() > $start));

        return [
            'bookings' => array_map(fn (Booking $booking): array => [
                'start' => $booking->start(),
                ...$this->bookingPresenter->present($booking, $context, $selection, $this->hours($booking, $day, $periods, $selection->area)),
            ], $ofDay),
            'isBookable' => $canBook
                && $this->rules->isTimeAllowed($selection->access, $room, $day->setTime(23, 59)->getTimestamp())
                && [] !== RoomDay::arrange($ofDay, DaySchedule::of($selection->area, $day, $periods))->freeSlots,
        ];
    }

    /**
     * Heures dans la journée : aucune quand la réservation la couvre en entier,
     * null au début ou à la fin quand elle vient de la veille ou continue le lendemain.
     *
     * @param list<string> $periods
     *
     * @return array{start: ?string, end: ?string, continuesBefore: bool, continuesAfter: bool}
     */
    private function hours(Booking $booking, \DateTimeImmutable $day, array $periods, Area $area): array
    {
        $midnight = $day->getTimestamp();
        $nextMidnight = $day->modify('+1 day')->getTimestamp();
        $continuesBefore = $booking->start() < $midnight;
        $continuesAfter = $booking->end() > $nextMidnight;
        $isAllDay = $booking->start() <= $midnight && $booking->end() >= $nextMidnight;
        [$start, $end] = $area->usesPeriods() ? self::periodLabels($booking, $day, $periods) : self::timeLabels($booking, $day, $area, $nextMidnight);

        return [
            'start' => $isAllDay || $continuesBefore ? null : $start,
            'end' => $isAllDay || $continuesAfter ? null : $end,
            'continuesBefore' => $continuesBefore,
            'continuesAfter' => $continuesAfter,
        ];
    }

    /** @return array{string, string} */
    private static function timeLabels(Booking $booking, \DateTimeImmutable $day, Area $area, int $nextMidnight): array
    {
        $format = $area->usesTwentyFourHourFormat() ? 'H:i' : 'h:ia';

        return [
            $day->setTimestamp($booking->start())->format($format),
            $booking->end() === $nextMidnight ? '24:00' : $day->setTimestamp($booking->end())->format($format),
        ];
    }

    /**
     * Le nom du premier et du dernier créneau occupés, que leur minute désigne.
     *
     * @param list<string> $periods
     *
     * @return array{string, string}
     */
    private static function periodLabels(Booking $booking, \DateTimeImmutable $day, array $periods): array
    {
        $name = static fn (int $timestamp, int $shift): string => $periods[max(0, min(\count($periods) - 1, (int) $day->setTimestamp($timestamp)->format('i') + $shift))] ?? '';

        return [$name($booking->start(), 0), $name($booking->end(), -1)];
    }
}
