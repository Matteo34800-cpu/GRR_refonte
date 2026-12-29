<?php

declare(strict_types=1);

namespace App\Booking;

use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;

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

    public static function fromPayload(Payload $payload, \DateTimeZone $timezone): self
    {
        $weekdays = $payload->ints('weekdays');
        $rule = RepetitionRule::tryFrom($payload->int('rule'));
        [$interval, $rank, $weekday] = [$payload->int('weeksInterval', 1), $payload->int('rank'), $payload->int('weekday')];
        if (null === $rule || $interval < 1 || $interval > 5 || $rank < 0 || $rank > self::LAST_RANK || [] !== array_diff([$weekday, ...$weekdays], range(0, 6))) {
            throw new ApiProblem(400, 'invalid_parameters');
        }
        if (RepetitionRule::Weekly === $rule && [] === $weekdays) {
            throw new ApiProblem(422, 'choose_a_day');
        }

        return new self(
            $rule,
            $payload->date('lastDay', $timezone) ?? throw new ApiProblem(422, 'incomplete_date'),
            $interval,
            $weekdays,
            $rank,
            $weekday,
            $payload->int('cycleDay'),
            $payload->bool('skipsPublicHolidays'),
            $payload->bool('skipsSchoolHolidays'),
        );
    }
}
