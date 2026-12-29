<?php

declare(strict_types=1);

namespace App\Planning;

use App\Access\AccessLevel;
use App\Booking\Booking;
use App\Booking\BookingRepository;
use App\Booking\BookingRules;
use App\Calendar\Calendars;
use App\Resource\Area;
use App\Resource\Room;
use App\Settings\Settings;
use App\Shared\Database\Tables;
use Doctrine\DBAL\Connection;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerInterface;

/** Planning du jour : une colonne par ressource, une ligne par créneau. */
final readonly class DayPlanning
{
    public function __construct(
        private BookingRepository $bookings,
        private BookingsContextLoader $contextLoader,
        private BookingPresenter $presenter,
        private BookingRules $rules,
        private Calendars $calendars,
        private Settings $settings,
        private Connection $connection,
        private Tables $tables,
        private HtmlSanitizerInterface $htmlSanitizer,
    ) {
    }

    /** @return array<string, mixed> */
    public function build(PlanningSelection $selection, \DateTimeImmutable $day): array
    {
        $area = $selection->area;
        $schedule = DaySchedule::of($area, $day, $this->connection, $this->tables);
        $isClosed = $this->calendars->isClosed($day, $area);
        $bookings = $isClosed ? [] : $this->bookings->between($selection->rooms, $schedule->start, $schedule->end());
        $context = $this->contextLoader->load($bookings, $area, $selection->user);
        $borrowings = $this->bookings->currentBorrowings($selection->rooms);

        return [
            'date' => $day->format('Y-m-d'),
            'previousDay' => $this->nextDisplayedDay($day, $area, '-1 day'),
            'nextDay' => $this->nextDisplayedDay($day, $area, '+1 day'),
            'dayType' => match (true) {
                $this->settings->bool('show_feries') && $this->calendars->isPublicHoliday($day) => 'publicHoliday',
                $this->settings->bool('show_holidays') && $this->calendars->isSchoolHoliday($day) => 'schoolHoliday',
                default => null,
            },
            'cycleDay' => $this->settings->bool('jours_cycles_actif') ? $this->calendars->cycleDay($day) : null,
            'isClosed' => $isClosed,
            'area' => ['id' => $area->id(), 'name' => $area->name()],
            'room' => $selection->room?->id(),
            'usesPeriods' => $area->usesPeriods(),
            'slots' => array_map(static fn (Slot $slot): array => [
                'label' => $slot->label, 'hour' => $slot->hour, 'minute' => $slot->minute, 'period' => $slot->period,
            ], $schedule->slots),
            'rooms' => array_map(function (Room $room) use ($selection, $schedule, $bookings, $context, $borrowings, $isClosed, $day): array {
                $ofRoom = array_filter($bookings, static fn (Booking $booking): bool => $booking->room() === $room);
                $arrangement = RoomDay::arrange($ofRoom, $schedule);

                return [
                    ...$this->room($room, $selection, $borrowings),
                    'bookings' => array_map(fn (array $block): array => [
                        'firstSlot' => $block['firstSlot'],
                        'slotCount' => $block['slotCount'],
                        ...$this->presenter->present($block['booking'], $context, $selection, $this->hours($block['booking'], $schedule, $day, $selection->area)),
                    ], $arrangement->blocks),
                    'bookableSlots' => $isClosed ? [] : $this->bookableSlots($room, $selection, $schedule, $arrangement->freeSlots, $day),
                ];
            }, $selection->rooms),
        ];
    }

    /**
     * @param array<int, int> $borrowings
     *
     * @return array<string, mixed>
     */
    private function room(Room $room, PlanningSelection $selection, array $borrowings): array
    {
        $level = $selection->access->levelOn($room);

        return [
            'id' => $room->id(),
            'name' => $room->name(),
            'description' => $room->description(),
            'capacity' => $room->capacity(),
            'isAvailable' => $room->isAvailable(),
            'isModerated' => $room->isModerated(),
            'commentHtml' => $this->htmlSanitizer->sanitize($room->planningCommentHtml()),
            'canOpenSheet' => $room->hasSheet() && $level->atLeast($this->settings->int('visu_fiche_description')),
            'canConfigure' => $level->atLeast($this->settings->int('acces_config') ?: AccessLevel::RoomManager->value),
            'borrowedBooking' => $room->tracksBorrowing() ? ($borrowings[$room->id()] ?? null) : null,
        ];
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

    private function nextDisplayedDay(\DateTimeImmutable $day, Area $area, string $step): string
    {
        $next = $day->modify($step);
        for ($tries = 1; $tries < 7 && !\in_array((int) $next->format('w'), $area->displayedDays(), true); ++$tries) {
            $next = $next->modify($step);
        }

        return $next->format('Y-m-d');
    }
}
