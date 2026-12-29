<?php

declare(strict_types=1);

namespace App\Booking\Editing;

use App\Resource\Area;
use App\Resource\PeriodNames;
use App\Shared\Api\ApiProblem;

/** Calcule le début et la fin d'une réservation à partir de la saisie : une date de fin, une durée, ou toute la journée. */
final readonly class TimeRangeReader
{
    private const PERIOD_SECONDS = 60;
    private const DAY = 86400;

    public function __construct(private PeriodNames $periodNames)
    {
    }

    public function read(BookingInput $input, Area $area): TimeRange
    {
        $duration = $input->duration;
        if ($input->isAllDay && DurationUnit::Days !== $duration?->unit) {
            return $this->wholeDay($input->start->day(), $area);
        }
        $start = $input->start->start($area);
        $end = match (true) {
            null !== $input->end => $input->end->end($area),
            null === $duration => throw new ApiProblem(422, 'incomplete_end_date'),
            DurationUnit::Periods === $duration->unit => $this->afterPeriods($start, (int) $duration->count, $area),
            default => self::after($start, $duration->seconds()),
        };
        if ($end < $start) {
            throw new ApiProblem(422, 'error_end_date');
        }

        return new TimeRange($start, $this->roundUp($start, $end, $area));
    }

    private function wholeDay(\DateTimeImmutable $day, Area $area): TimeRange
    {
        return $area->usesPeriods()
            ? new TimeRange($day->setTime(12, 0), $day->setTime(12, \count($this->periodNames->of($area))))
            : new TimeRange($day->setTime($area->openingHour(), 0), $day->setTime($area->closingHour(), $area->closingMinutes()));
    }

    /** Une réservation qui dépasse le dernier créneau du jour continue au premier créneau du lendemain. */
    private function afterPeriods(\DateTimeImmutable $start, int $count, Area $area): \DateTimeImmutable
    {
        $perDay = max(1, \count($this->periodNames->of($area)));
        $last = (int) $start->format('i') + max(1, $count) - 1;

        return $start->modify(\sprintf('+%d days', intdiv($last, $perDay)))->setTime(12, $last % $perDay + 1);
    }

    /** Une durée en jours garde la même heure, même quand on change d'heure entre-temps. */
    private static function after(\DateTimeImmutable $start, int $seconds): \DateTimeImmutable
    {
        return $start
            ->modify(\sprintf('%+d days', intdiv($seconds, self::DAY)))
            ->modify(\sprintf('%+d seconds', $seconds % self::DAY));
    }

    /** Une réservation occupe un nombre entier de créneaux, au moins un. */
    private function roundUp(\DateTimeImmutable $start, \DateTimeImmutable $end, Area $area): \DateTimeImmutable
    {
        $slot = $area->usesPeriods() ? self::PERIOD_SECONDS : max(1, $area->slotSeconds());
        $seconds = $end->getTimestamp() - $start->getTimestamp();
        $excess = $seconds % $slot;

        return 0 === $excess && $seconds > 0 ? $end : $end->modify(\sprintf('+%d seconds', $slot - $excess));
    }
}
