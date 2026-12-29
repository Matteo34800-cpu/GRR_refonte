<?php

declare(strict_types=1);

namespace App\Resource;

use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;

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
        public array $displayedDays = [0, 1, 2, 3, 4, 5, 6],
        public bool $usesPeriods = false,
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

    /** Ramène les valeurs incohérentes à la plus proche qui convient, comme l'ancienne version. */
    public static function fromPayload(Payload $payload): self
    {
        $usesPeriods = $payload->bool('usesPeriods');
        $periods = array_values($payload->stringsById('periods'));
        if ($usesPeriods && ([] === $periods || \count($periods) > self::MAX_PERIODS)) {
            throw new ApiProblem(422, 'invalid_parameters');
        }
        $displayedDays = array_values(array_intersect(range(0, 6), $payload->ints('displayedDays')));
        $weekStart = self::within(0, $payload->int('weekStart'), 6);
        while ([] !== $displayedDays && !\in_array($weekStart, $displayedDays, true)) {
            $weekStart = ($weekStart + 1) % 7;
        }
        $slot = $payload->int('slotSeconds') > 0 ? $payload->int('slotSeconds') : 1800;
        $defaultDuration = intdiv(max($slot, $payload->int('defaultDuration')), $slot) * $slot;
        $maxDuration = max(-1, $payload->int('maxDuration', -1));
        if (!$usesPeriods && $maxDuration >= 0) {
            $maxDuration = max($maxDuration, intdiv($defaultDuration, 60));
        }
        $openingHour = self::within(0, $payload->int('openingHour'), 23);

        return new self(
            name: $payload->string('name'),
            position: $payload->int('position'),
            isRestricted: $payload->bool('isRestricted'),
            weekStart: $weekStart,
            displayedDays: $displayedDays,
            usesPeriods: $usesPeriods,
            periods: $usesPeriods ? $periods : [],
            openingHour: $openingHour,
            closingHour: self::within($openingHour, $payload->int('closingHour'), 23),
            closingMinutes: self::within(0, $payload->int('closingMinutes'), 59),
            slotSeconds: $slot,
            defaultDuration: $defaultDuration,
            usesTwentyFourHourFormat: $payload->bool('usesTwentyFourHourFormat'),
            titlePolicy: (TitlePolicy::tryFrom($payload->int('titlePolicy')) ?? TitlePolicy::Required)->value,
            descriptionPolicy: (DescriptionPolicy::tryFrom($payload->int('descriptionPolicy')) ?? DescriptionPolicy::Optional)->value,
            acceptsAttachments: $payload->bool('acceptsAttachments'),
            minimumLevelToSeeAttachments: self::within(1, $payload->int('minimumLevelToSeeAttachments'), 6),
            minimumLevelToAttach: self::within(1, $payload->int('minimumLevelToAttach'), 6),
            ipAddress: $payload->string('ipAddress'),
            maxBookingsPerUser: max(-1, $payload->int('maxBookingsPerUser', -1)),
            maxDuration: $maxDuration,
            maxSeriesDays: max(-1, $payload->int('maxSeriesDays', -1)),
        );
    }

    private static function within(int $minimum, int $value, int $maximum): int
    {
        return min($maximum, max($minimum, $value));
    }
}
