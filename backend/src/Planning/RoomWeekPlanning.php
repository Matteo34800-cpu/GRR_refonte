<?php

declare(strict_types=1);

namespace App\Planning;

use App\Booking\BookingRepository;
use App\Resource\PeriodNames;
use App\Resource\Room;
use App\Shared\Api\ApiProblem;

/** Semaine d'une ressource : une colonne par jour, une ligne par créneau. */
final readonly class RoomWeekPlanning
{
    public function __construct(
        private BookingRepository $bookings,
        private BookingsContextLoader $contextLoader,
        private PeriodNames $periodNames,
        private DayPresenter $dayPresenter,
        private RoomPresenter $roomPresenter,
        private SlotGrid $grid,
    ) {
    }

    /** @return array<string, mixed> */
    public function build(PlanningSelection $selection, \DateTimeImmutable $date): array
    {
        $room = $selection->room ?? throw new ApiProblem(404, 'ressource_ou_domaine_non_defini');
        $area = $selection->area;
        $week = Period::weekOf($date, $area->weekStart());
        $periods = $this->periodNames->of($area);
        $bookings = $this->bookings->between([$room], $week->start(), $week->end());
        $context = $this->contextLoader->load($bookings, $area, $selection->user);

        return [
            'date' => $date->format('Y-m-d'),
            'firstDay' => $week->first->format('Y-m-d'),
            'lastDay' => $week->last->format('Y-m-d'),
            'previous' => $week->first->modify('-7 days')->format('Y-m-d'),
            'next' => $week->first->modify('+7 days')->format('Y-m-d'),
            'area' => ['id' => $area->id(), 'name' => $area->name()],
            'room' => $this->roomPresenter->presentAll($selection)[$room->id()],
            'usesPeriods' => $area->usesPeriods(),
            'slots' => $this->grid->rows(DaySchedule::of($area, $week->first, $periods)),
            'days' => array_map(fn (\DateTimeImmutable $day): array => $this->day($day, $room, $periods, $bookings, $context, $selection), $week->displayedDays($area)),
        ];
    }

    /**
     * @param list<string>               $periods
     * @param list<\App\Booking\Booking> $bookings
     *
     * @return array<string, mixed>
     */
    private function day(\DateTimeImmutable $day, Room $room, array $periods, array $bookings, BookingsContext $context, PlanningSelection $selection): array
    {
        $details = $this->dayPresenter->present($day, $selection->area);
        $schedule = DaySchedule::of($selection->area, $day, $periods);

        return [...$details, ...$this->grid->column($room, $day, $details['isClosed'], $schedule, $bookings, $context, $selection)];
    }
}
