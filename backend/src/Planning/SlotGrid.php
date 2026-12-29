<?php

declare(strict_types=1);

namespace App\Planning;

use App\Booking\Booking;
use App\Booking\BookingRules;
use App\Resource\Area;
use App\Resource\Room;

/** Grille horaire d'une ressource pour un jour : une colonne du planning du jour ou de la semaine. */
final readonly class SlotGrid
{
    public function __construct(private BookingPresenter $presenter, private BookingRules $rules)
    {
    }

    /**
     * @param list<Booking> $bookings réservations du planning, dont celles d'autres jours ou d'autres ressources
     *
     * @return array{bookings: list<array<string, mixed>>, bookableSlots: list<int>}
     */
    public function column(Room $room, \DateTimeImmutable $day, bool $isClosed, DaySchedule $schedule, array $bookings, BookingsContext $context, PlanningSelection $selection): array
    {
        if ($isClosed) {
            return ['bookings' => [], 'bookableSlots' => []];
        }
        $arrangement = RoomDay::arrange(array_filter($bookings, static fn (Booking $booking): bool => $booking->room() === $room), $schedule);

        return [
            'bookings' => array_map(fn (array $block): array => [
                'firstSlot' => $block['firstSlot'],
                'slotCount' => $block['slotCount'],
                ...$this->presenter->present($block['booking'], $context, $selection, $this->hours($block['booking'], $schedule, $day, $selection->area)),
            ], $arrangement->blocks),
            'bookableSlots' => $this->bookableSlots($room, $selection, $schedule, $arrangement->freeSlots, $day),
        ];
    }

    /** @return list<array{label: string, hour: int, minute: int, period: ?int}> */
    public function rows(DaySchedule $schedule): array
    {
        return array_map(static fn (Slot $slot): array => [
            'label' => $slot->label, 'hour' => $slot->hour, 'minute' => $slot->minute, 'period' => $slot->period,
        ], $schedule->slots);
    }

    /**
     * @param list<int> $freeSlots
     *
     * @return list<int>
     */
    private function bookableSlots(Room $room, PlanningSelection $selection, DaySchedule $schedule, array $freeSlots, \DateTimeImmutable $day): array
    {
        if (!$this->rules->canBook($selection->user, $selection->access, $room)) {
            return [];
        }
        // Un créneau intitulé n'a pas d'heure : il est réservable jusqu'à la fin de la journée
        $endOfDay = $selection->area->usesPeriods() ? $day->setTime(23, 59)->getTimestamp() : null;

        return array_values(array_filter(
            $freeSlots,
            fn (int $slot): bool => $this->rules->isTimeAllowed($selection->access, $room, $endOfDay ?? $schedule->slots[$slot]->start),
        ));
    }

    /**
     * Partie de la réservation comprise dans la journée affichée.
     *
     * @return array{start: string, end: string}|null
     */
    private function hours(Booking $booking, DaySchedule $schedule, \DateTimeImmutable $day, Area $area): ?array
    {
        if ($area->usesPeriods()) {
            return null;
        }
        $closing = $day->setTime($area->closingHour(), $area->closingMinutes())->getTimestamp();
        $end = $day->setTimestamp(min($closing, $booking->end()))->format('H:i');

        return [
            'start' => $day->setTimestamp(max($schedule->start, $booking->start()))->format('H:i'),
            'end' => '00:00' === $end ? '24:00' : $end,
        ];
    }
}
