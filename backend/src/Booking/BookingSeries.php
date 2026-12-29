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
        return max(1, $this->weeksInterval ?? 1);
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
