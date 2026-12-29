<?php

declare(strict_types=1);

namespace App\Resource;

use App\Shared\Validation\ListOf;
use Symfony\Component\Validator\Constraints as Assert;

/** Ce que l'administrateur règle sur un domaine. Les valeurs par défaut sont celles d'un nouveau domaine. */
final readonly class AreaDetails
{
    private const MAX_PERIODS = 50;

    /**
     * @param int          $weekStart     0 pour dimanche
     * @param list<int>    $displayedDays 0 pour dimanche
     * @param list<string> $periods       créneaux intitulés ; vide si le domaine utilise des heures
     * @param int          $maxDuration   en minutes, ou en jours avec des créneaux intitulés ; -1 : pas de limite
     */
    public function __construct(
        public string $name = '',
        public int $position = 0,
        public bool $isRestricted = false,
        public int $weekStart = 1,
        #[ListOf('int')]
        public array $displayedDays = [0, 1, 2, 3, 4, 5, 6],
        public bool $usesPeriods = false,
        #[ListOf('string')]
        public array $periods = [],
        public int $openingHour = 8,
        public int $closingHour = 19,
        public int $closingMinutes = 0,
        public int $slotSeconds = 1800,
        public int $defaultDuration = 1800,
        public bool $usesTwentyFourHourFormat = true,
        public int $titlePolicy = 1,
        public int $descriptionPolicy = 0,
        public bool $acceptsAttachments = false,
        public int $minimumLevelToSeeAttachments = 1,
        public int $minimumLevelToAttach = 1,
        public string $ipAddress = '',
        public int $maxBookingsPerUser = -1,
        public int $maxDuration = -1,
        public int $maxSeriesDays = -1,
    ) {
    }

    #[Assert\IsTrue(message: 'invalid_parameters')]
    public function hasPossiblePeriods(): bool
    {
        return !$this->usesPeriods || ([] !== $this->periods && \count($this->periods) <= self::MAX_PERIODS);
    }

    /** Ramène les valeurs incohérentes à la plus proche qui convient, comme l'ancienne version. */
    public function coherent(): self
    {
        $displayedDays = array_values(array_intersect(range(0, 6), $this->displayedDays));
        $weekStart = self::within(0, $this->weekStart, 6);
        while ([] !== $displayedDays && !\in_array($weekStart, $displayedDays, true)) {
            $weekStart = ($weekStart + 1) % 7;
        }
        $slot = $this->slotSeconds > 0 ? $this->slotSeconds : 1800;
        $defaultDuration = intdiv(max($slot, $this->defaultDuration), $slot) * $slot;
        $maxDuration = max(-1, $this->maxDuration);
        if (!$this->usesPeriods && $maxDuration >= 0) {
            $maxDuration = max($maxDuration, intdiv($defaultDuration, 60));
        }
        $openingHour = self::within(0, $this->openingHour, 23);

        return new self(...[
            ...get_object_vars($this),
            'weekStart' => $weekStart,
            'displayedDays' => $displayedDays,
            'periods' => $this->usesPeriods ? $this->periods : [],
            'openingHour' => $openingHour,
            'closingHour' => self::within($openingHour, $this->closingHour, 23),
            'closingMinutes' => self::within(0, $this->closingMinutes, 59),
            'slotSeconds' => $slot,
            'defaultDuration' => $defaultDuration,
            'titlePolicy' => (TitlePolicy::tryFrom($this->titlePolicy) ?? TitlePolicy::Required)->value,
            'descriptionPolicy' => (DescriptionPolicy::tryFrom($this->descriptionPolicy) ?? DescriptionPolicy::Optional)->value,
            'minimumLevelToSeeAttachments' => self::within(1, $this->minimumLevelToSeeAttachments, 6),
            'minimumLevelToAttach' => self::within(1, $this->minimumLevelToAttach, 6),
            'maxBookingsPerUser' => max(-1, $this->maxBookingsPerUser),
            'maxDuration' => $maxDuration,
            'maxSeriesDays' => max(-1, $this->maxSeriesDays),
        ]);
    }

    private static function within(int $minimum, int $value, int $maximum): int
    {
        return min($maximum, max($minimum, $value));
    }
}
