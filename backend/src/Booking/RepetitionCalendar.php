<?php

declare(strict_types=1);

namespace App\Booking;

use App\Calendar\Calendars;
use App\Resource\Area;
use App\Settings\Settings;

/** Calcule les jours d'une série. Le jour saisi en fait toujours partie, sauf s'il est fermé ou si la règle suit les jours de cycle. */
final readonly class RepetitionCalendar
{
    public function __construct(private Calendars $calendars, private Settings $settings)
    {
    }

    /** @return list<\DateTimeImmutable> à minuit */
    public function days(Repetition $repetition, \DateTimeImmutable $firstDay, Area $area): array
    {
        $days = [];
        foreach ($this->candidates($repetition, $firstDay, $area) as $day) {
            if (!$this->calendars->isClosed($day, $area)
                && !($this->skipsPublicHolidays($repetition) && $this->calendars->isPublicHoliday($day))
                && !($this->skipsSchoolHolidays($repetition) && $this->calendars->isSchoolHoliday($day))) {
                $days[] = $day;
            }
        }

        return $days;
    }

    public function skipsPublicHolidays(Repetition $repetition): bool
    {
        return $repetition->skipsPublicHolidays && $this->offersPublicHolidays();
    }

    public function skipsSchoolHolidays(Repetition $repetition): bool
    {
        return $repetition->skipsSchoolHolidays && $this->offersSchoolHolidays();
    }

    public function offersPublicHolidays(): bool
    {
        return $this->settings->bool('show_feries') && $this->settings->bool('periodicite_hors_feries');
    }

    public function offersSchoolHolidays(): bool
    {
        return $this->settings->bool('show_holidays') && $this->settings->bool('periodicite_hors_vacances');
    }

    /** @return iterable<\DateTimeImmutable> */
    private function candidates(Repetition $repetition, \DateTimeImmutable $first, Area $area): iterable
    {
        $lastBookable = (new \DateTimeImmutable('@'.$this->settings->int('end_bookings')))->setTimezone($first->getTimezone())->setTime(0, 0);
        $last = min($repetition->lastDay, $lastBookable);
        if (\in_array($repetition->rule, [RepetitionRule::Daily, RepetitionRule::Weekly, RepetitionRule::CycleDay], true)) {
            $firstWeek = self::weekOf($first, $area);
            for ($day = $first; $day <= $last; $day = $day->modify('+1 day')) {
                $isIncluded = match ($repetition->rule) {
                    RepetitionRule::Weekly => $day == $first || \in_array((int) $day->format('w'), $repetition->weekdays, true)
                        && 0 === intdiv((int) $firstWeek->diff(self::weekOf($day, $area))->days, 7) % $repetition->weeksInterval,
                    RepetitionRule::CycleDay => $this->calendars->cycleDay($day) === (string) $repetition->cycleDay,
                    default => true,
                };
                if ($isIncluded) {
                    yield $day;
                }
            }

            return;
        }
        if ($first <= $last) {
            yield $first;
        }
        $step = RepetitionRule::Yearly === $repetition->rule ? 12 : 1;
        for ($months = $step; ($month = $first->modify('first day of this month')->modify("+$months months")) <= $last; $months += $step) {
            $day = self::dayInMonth($repetition, $first, $month);
            if (null !== $day && $day <= $last) {
                yield $day;
            }
        }
    }

    /** Null si ce mois n'a pas ce jour : pas de 31 en avril, pas toujours de cinquième lundi. */
    private static function dayInMonth(Repetition $repetition, \DateTimeImmutable $first, \DateTimeImmutable $month): ?\DateTimeImmutable
    {
        $dayOfMonth = (int) $first->format('j');
        if (RepetitionRule::MonthlyByRank === $repetition->rule) {
            return self::weekdayInMonth($month, $repetition->weekday, $repetition->rank);
        }
        if (RepetitionRule::MonthlyByWeekday === $repetition->rule) {
            // Le cinquième mardi devient le dernier dans les mois qui n'en ont que quatre
            $rank = intdiv($dayOfMonth - 1, 7);

            return self::weekdayInMonth($month, (int) $first->format('w'), 4 === $rank ? Repetition::LAST_RANK : $rank);
        }

        return $dayOfMonth <= (int) $month->format('t') ? $month->modify('+'.($dayOfMonth - 1).' days') : null;
    }

    private static function weekdayInMonth(\DateTimeImmutable $month, int $weekday, int $rank): ?\DateTimeImmutable
    {
        $first = ($weekday - (int) $month->format('w') + 7) % 7;
        $offset = $first + 7 * (Repetition::LAST_RANK === $rank ? intdiv((int) $month->format('t') - 1 - $first, 7) : $rank);

        return $offset < (int) $month->format('t') ? $month->modify("+$offset days") : null;
    }

    private static function weekOf(\DateTimeImmutable $day, Area $area): \DateTimeImmutable
    {
        return $day->modify('-'.(((int) $day->format('w') - $area->weekStart() + 7) % 7).' days');
    }
}
