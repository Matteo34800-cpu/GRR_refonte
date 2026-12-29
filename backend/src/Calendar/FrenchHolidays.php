<?php

declare(strict_types=1);

namespace App\Calendar;

/** Jours fériés en France métropolitaine. */
final class FrenchHolidays
{
    private const FIXED = ['01-01', '05-01', '05-08', '07-14', '08-15', '11-01', '11-11', '12-25'];
    /** Lundi de Pâques, Ascension, lundi de Pentecôte. */
    private const DAYS_AFTER_EASTER = [1, 39, 50];

    /** @return list<string> « AAAA-MM-JJ » */
    public static function of(int $year): array
    {
        $days = array_map(static fn (string $day): string => "$year-$day", self::FIXED);
        foreach (self::DAYS_AFTER_EASTER as $offset) {
            $days[] = self::easter($year)->modify("+$offset days")->format('Y-m-d');
        }
        $days = array_values(array_unique($days));
        sort($days);

        return $days;
    }

    /** Algorithme de Butcher, pour le calendrier grégorien. */
    private static function easter(int $year): \DateTimeImmutable
    {
        $a = $year % 19;
        [$b, $c] = [intdiv($year, 100), $year % 100];
        $h = (19 * $a + $b - intdiv($b, 4) - intdiv($b - intdiv($b + 8, 25) + 1, 3) + 15) % 30;
        $l = (32 + 2 * ($b % 4) + 2 * intdiv($c, 4) - $h - $c % 4) % 7;
        $n = $h + $l - 7 * intdiv($a + 11 * $h + 22 * $l, 451) + 114;

        return new \DateTimeImmutable(\sprintf('%d-%02d-%02d', $year, intdiv($n, 31), $n % 31 + 1), new \DateTimeZone('UTC'));
    }
}
