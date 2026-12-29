<?php

declare(strict_types=1);

namespace App\Planning;

use App\Resource\Area;

/** Suite de jours entiers affichée par un planning : une semaine, ou un ou plusieurs mois. */
final readonly class Period
{
    private function __construct(public \DateTimeImmutable $first, public \DateTimeImmutable $last)
    {
    }

    public static function weekOf(\DateTimeImmutable $day, int $weekStart): self
    {
        $first = $day->modify(\sprintf('-%d days', ((int) $day->format('w') - $weekStart + 7) % 7));

        return new self($first, $first->modify('+6 days'));
    }

    /** Du premier jour du mois de $from au dernier jour du mois de $to. */
    public static function months(\DateTimeImmutable $from, \DateTimeImmutable $to): self
    {
        return new self($from->modify('first day of this month'), $to->modify('last day of this month'));
    }

    public function start(): int
    {
        return $this->first->setTime(0, 0)->getTimestamp();
    }

    public function end(): int
    {
        return $this->last->modify('+1 day')->setTime(0, 0)->getTimestamp();
    }

    /** @return list<\DateTimeImmutable> sans les jours de la semaine masqués dans ce domaine */
    public function displayedDays(Area $area): array
    {
        $days = [];
        for ($day = $this->first; $day <= $this->last; $day = $day->modify('+1 day')) {
            if (\in_array((int) $day->format('w'), $area->displayedDays() ?: range(0, 6), true)) {
                $days[] = $day;
            }
        }

        return $days;
    }
}
