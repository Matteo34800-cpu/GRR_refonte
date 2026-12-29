<?php

declare(strict_types=1);

namespace App\Booking;

use Doctrine\ORM\Mapping as ORM;

/** Règle de répétition commune aux réservations d'une série. */
#[ORM\Entity]
#[ORM\Table(name: 'repeat')]
class BookingSeries
{
    /** Valeur des colonnes « vacances » et « feries » quand la série saute ces jours. */
    private const SKIPPED = 2;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private int $id;

    #[ORM\Column(name: 'start_time')]
    private int $start = 0;

    #[ORM\Column(name: 'end_time')]
    private int $end = 0;

    #[ORM\Column(name: 'rep_type')]
    private int $rule = 0;

    #[ORM\Column(name: 'end_date')]
    private int $lastDay = 0;

    /** Un chiffre par jour de la semaine à partir du dimanche, 1 pour ceux de la série. */
    #[ORM\Column(name: 'rep_opt', length: 32)]
    private string $weekdays = '';

    #[ORM\Column(name: 'rep_num_weeks', nullable: true)]
    private ?int $weeksInterval = 0;

    #[ORM\Column(name: 'vacances')]
    private int $schoolHolidays = 0;

    #[ORM\Column(name: 'feries')]
    private int $publicHolidays = 0;

    #[ORM\Column(name: 'room_id')]
    private int $roomId = 0;

    #[ORM\Column(name: 'jours')]
    private int $cycleDay = 0;

    public function __construct(Repetition $repetition, int $roomId, \DateTimeInterface $start, \DateTimeInterface $end, bool $skipsPublicHolidays, bool $skipsSchoolHolidays)
    {
        $this->roomId = $roomId;
        $this->start = $start->getTimestamp();
        $this->end = $end->getTimestamp();
        $this->rule = $repetition->rule->value;
        $this->lastDay = $repetition->lastDay->getTimestamp();
        // Les mêmes colonnes servent aux séries hebdomadaires et à celles qui suivent un rang dans le mois
        if (RepetitionRule::Weekly === $repetition->rule) {
            $this->weeksInterval = $repetition->weeksInterval;
            $this->weekdays = implode('', array_map(static fn (int $day): string => \in_array($day, $repetition->weekdays, true) ? '1' : '0', range(0, 6)));
        } elseif (RepetitionRule::MonthlyByRank === $repetition->rule) {
            $this->weeksInterval = $repetition->rank;
            $this->weekdays = (string) $repetition->weekday;
        } elseif (RepetitionRule::CycleDay === $repetition->rule) {
            $this->cycleDay = $repetition->cycleDay;
        }
        $this->schoolHolidays = $skipsSchoolHolidays ? self::SKIPPED : 0;
        $this->publicHolidays = $skipsPublicHolidays ? self::SKIPPED : 0;
    }

    public function id(): int
    {
        return $this->id;
    }

    public function start(): int
    {
        return $this->start;
    }

    public function end(): int
    {
        return $this->end;
    }

    public function rule(): ?RepetitionRule
    {
        return RepetitionRule::tryFrom($this->rule);
    }

    public function lastDay(): int
    {
        return $this->lastDay;
    }

    /** @return list<int> 0 pour dimanche */
    public function weekdays(): array
    {
        return array_keys(array_filter(str_split($this->weekdays), static fn (string $flag): bool => '1' === $flag));
    }

    /** 1 pour toutes les semaines, 2 pour une semaine sur deux… */
    public function weeksInterval(): int
    {
        return RepetitionRule::Weekly === $this->rule() ? max(1, $this->weeksInterval ?? 1) : 1;
    }

    /** Rang dans le mois, voir Repetition. */
    public function rank(): int
    {
        return RepetitionRule::MonthlyByRank === $this->rule() ? $this->weeksInterval ?? 0 : 0;
    }

    /** Jour de ce rang, 0 pour dimanche. */
    public function rankedWeekday(): int
    {
        return RepetitionRule::MonthlyByRank === $this->rule() ? (int) $this->weekdays : 0;
    }

    public function skipsSchoolHolidays(): bool
    {
        return self::SKIPPED === $this->schoolHolidays;
    }

    public function skipsPublicHolidays(): bool
    {
        return self::SKIPPED === $this->publicHolidays;
    }
}
