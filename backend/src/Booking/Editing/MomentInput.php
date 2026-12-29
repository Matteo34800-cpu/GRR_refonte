<?php

declare(strict_types=1);

namespace App\Booking\Editing;

use App\Resource\Area;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;

/** Début ou fin saisis : une heure, ou le numéro d'un créneau intitulé. */
final readonly class MomentInput
{
    /** Les créneaux intitulés sont enregistrés comme les minutes qui suivent midi. */
    private const PERIODS_HOUR = 12;

    private function __construct(private \DateTimeImmutable $date, private ?string $time, private ?int $period)
    {
    }

    /** Une heure exacte, déjà lue. */
    public static function at(\DateTimeImmutable $moment): self
    {
        return new self($moment->setTime(0, 0), $moment->format('H:i'), null);
    }

    public static function fromPayload(Payload $payload, \DateTimeZone $timezone, string $errorKey): self
    {
        $date = $payload->date('date', $timezone) ?? throw new ApiProblem(422, $errorKey);
        $time = $payload->optionalString('time');
        if (null !== $time && !preg_match('/^([01]?\d|2[0-3]):[0-5]\d$/', $time)) {
            throw new ApiProblem(422, 'heure_invalide');
        }

        return new self($date, $time, $payload->optionalInt('period'));
    }

    public function day(): \DateTimeImmutable
    {
        return $this->date;
    }

    public function start(Area $area): \DateTimeImmutable
    {
        return $area->usesPeriods()
            ? $this->date->setTime(self::PERIODS_HOUR, max(0, $this->period ?? throw new ApiProblem(422, 'missing_period')))
            : $this->clock();
    }

    /** Le créneau de fin est occupé jusqu'au bout. */
    public function end(Area $area): \DateTimeImmutable
    {
        return $area->usesPeriods()
            ? $this->date->setTime(self::PERIODS_HOUR, max(0, $this->period ?? throw new ApiProblem(422, 'missing_end_period')) + 1)
            : $this->clock();
    }

    private function clock(): \DateTimeImmutable
    {
        [$hour, $minute] = explode(':', $this->time ?? throw new ApiProblem(422, 'heure_invalide'));

        return $this->date->setTime((int) $hour, (int) $minute);
    }
}
