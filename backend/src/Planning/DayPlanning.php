<?php

declare(strict_types=1);

namespace App\Planning;

use App\Booking\BookingRepository;
use App\Resource\Area;
use App\Resource\PeriodNames;
use App\Resource\Room;

/** Planning du jour : une colonne par ressource, une ligne par créneau. */
final readonly class DayPlanning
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
    public function build(PlanningSelection $selection, \DateTimeImmutable $day): array
    {
        $area = $selection->area;
        $schedule = DaySchedule::of($area, $day, $this->periodNames->of($area));
        $bookings = $this->bookings->between($selection->rooms, $schedule->start, $schedule->end());
        $context = $this->contextLoader->load($bookings, $area, $selection->user);
        $dayDetails = $this->dayPresenter->present($day, $area);
        $rooms = $this->roomPresenter->presentAll($selection);

        return [
            ...$dayDetails,
            'previousDay' => $this->nextDisplayedDay($day, $area, '-1 day'),
            'nextDay' => $this->nextDisplayedDay($day, $area, '+1 day'),
            'area' => ['id' => $area->id(), 'name' => $area->name()],
            'room' => $selection->room?->id(),
            'usesPeriods' => $area->usesPeriods(),
            'slots' => $this->grid->rows($schedule),
            'rooms' => array_map(fn (Room $room): array => [
                ...$rooms[$room->id()],
                ...$this->grid->column($room, $day, $dayDetails['isClosed'], $schedule, $bookings, $context, $selection),
            ], $selection->rooms),
        ];
    }

    private function nextDisplayedDay(\DateTimeImmutable $day, Area $area, string $step): string
    {
        $next = $day->modify($step);
        for ($tries = 1; $tries < 7 && !\in_array((int) $next->format('w'), $area->displayedDays(), true); ++$tries) {
            $next = $next->modify($step);
        }

        return $next->format('Y-m-d');
    }
}
