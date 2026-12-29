<?php

declare(strict_types=1);

namespace App\Import;

/** Cours d'un emploi du temps hebdomadaire. Les heures sont en minutes depuis minuit. */
final readonly class TimetableSlot
{
    private const WEEKDAYS = ['dim', 'lun', 'mar', 'mer', 'jeu', 'ven', 'sam'];
    private const TIME = '([01]?\d|2[0-3])(?:h([0-5]\d)?)?';
    private const DAY_MINUTES = 24 * 60;

    /**
     * @param int          $weekday 0 pour dimanche
     * @param list<string> $classes
     */
    public function __construct(public int $weekday, public string $room, public int $start, public int $end, public array $classes, public string $subject, public string $teacher)
    {
    }

    /** @return ?int 0 pour dimanche, d'après les trois premières lettres */
    public static function weekday(string $name): ?int
    {
        $weekday = array_search(substr(strtolower($name), 0, 3), self::WEEKDAYS, true);

        return false === $weekday ? null : $weekday;
    }

    /** @return array{int, int}|null début et fin de « 8h00-9h30 », ou de « 8h00 » qui dure une heure */
    public static function hours(string $text): ?array
    {
        if (1 !== preg_match('/^'.self::TIME.'(?:-'.self::TIME.')?$/', strtolower(str_replace(' ', '', $text)), $parts, \PREG_UNMATCHED_AS_NULL)) {
            return null;
        }
        $start = 60 * (int) $parts[1] + (int) $parts[2];
        $end = isset($parts[3]) ? 60 * (int) $parts[3] + (int) ($parts[4] ?? 0) : $start + 60;

        return $end > $start && $end <= self::DAY_MINUTES ? [$start, $end] : null;
    }

    /**
     * Réunit les classes qui ont cours ensemble, puis les heures qui se suivent d'un même cours.
     *
     * @param list<self> $slots
     *
     * @return list<self>
     */
    public static function merge(array $slots): array
    {
        $key = static fn (self $slot): array => [$slot->weekday, $slot->room, $slot->start, $slot->end];
        usort($slots, static fn (self $a, self $b): int => [...$key($a), $a->classes, $a->subject] <=> [...$key($b), $b->classes, $b->subject]);
        $merged = [];
        foreach ($slots as $slot) {
            $last = array_pop($merged);
            if (null !== $last && $key($last) === $key($slot)) {
                $merged[] = $last->with($last->end, array_values(array_unique([...$last->classes, ...$slot->classes])));
            } else {
                array_push($merged, ...(null === $last ? [] : [$last]), ...[$slot]);
            }
        }
        $courses = [];
        foreach ($merged as $slot) {
            $last = array_pop($courses);
            if (null !== $last && $last->isFollowedBy($slot)) {
                $courses[] = $last->with($slot->end, $last->classes);
            } else {
                array_push($courses, ...(null === $last ? [] : [$last]), ...[$slot]);
            }
        }

        return $courses;
    }

    public function title(): string
    {
        return implode(' et ', array_filter($this->classes)).' - '.$this->subject;
    }

    private function isFollowedBy(self $next): bool
    {
        return [$this->weekday, $this->room, $this->end, $this->classes, $this->subject] === [$next->weekday, $next->room, $next->start, $next->classes, $next->subject];
    }

    /** @param list<string> $classes */
    private function with(int $end, array $classes): self
    {
        return new self($this->weekday, $this->room, $this->start, $end, $classes, $this->subject, $this->teacher);
    }
}
