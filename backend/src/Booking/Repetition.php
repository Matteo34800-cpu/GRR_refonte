<?php

declare(strict_types=1);

namespace App\Booking;

/** Quels jours une série se répète. Seules les valeurs utiles à la règle choisie comptent. */
final readonly class Repetition
{
    /** Rang qui désigne la dernière semaine du mois. */
    public const LAST_RANK = 5;

    /**
     * @param int       $weeksInterval 1 pour toutes les semaines, 2 pour une semaine sur deux…
     * @param list<int> $weekdays      jours d'une série hebdomadaire, 0 pour dimanche
     * @param int       $rank          rang dans le mois : 0 pour le premier, 5 pour le dernier
     * @param int       $weekday       jour de ce rang, 0 pour dimanche
     */
    public function __construct(
        public RepetitionRule $rule,
        public \DateTimeImmutable $lastDay,
        public int $weeksInterval = 1,
        public array $weekdays = [],
        public int $rank = 0,
        public int $weekday = 0,
        public int $cycleDay = 0,
        public bool $skipsPublicHolidays = false,
        public bool $skipsSchoolHolidays = false,
    ) {
    }
}
