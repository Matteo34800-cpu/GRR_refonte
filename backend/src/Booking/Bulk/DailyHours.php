<?php

declare(strict_types=1);

namespace App\Booking\Bulk;

use App\Booking\Editing\TimeRange;
use App\Planning\DaySchedule;
use App\Resource\Area;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;

/**
 * Horaire à appliquer à chaque journée d'une opération : des heures ou des créneaux intitulés selon les domaines choisis.
 * S'ils sont de types différents, c'est la journée entière.
 */
final readonly class DailyHours
{
    private const TIME = '/^([01]\d|2[0-3]):([0-5]\d)$/';

    /**
     * @param array{int, int}|null $start heure et minute, ou null pour la journée entière
     * @param array{int, int}|null $end
     */
    private function __construct(private ?array $start, private ?array $end)
    {
    }

    /**
     * @param non-empty-list<Area> $areas
     * @param list<string>         $periods intitulés des créneaux du premier domaine
     */
    public static function read(Payload $payload, array $areas, array $periods): self
    {
        $usesPeriods = array_unique(array_map(static fn (Area $area): bool => $area->usesPeriods(), $areas));
        if (\count($usesPeriods) > 1) {
            return new self(null, null);
        }
        if ($usesPeriods[0]) {
            [$first, $last] = [$payload->int('firstPeriod'), $payload->int('lastPeriod')];
            if (!isset($periods[$first], $periods[$last]) || $last < $first) {
                throw new ApiProblem(422, 'admin_reservation_bloc_horaire_invalide');
            }

            return new self([12, $first], [12, $last + 1]);
        }
        if (!preg_match(self::TIME, $payload->string('startTime'), $start) || !preg_match(self::TIME, $payload->string('endTime'), $end) || $end[0] <= $start[0]) {
            throw new ApiProblem(422, 'admin_reservation_bloc_horaire_invalide');
        }

        return new self([(int) $start[1], (int) $start[2]], [(int) $end[1], (int) $end[2]]);
    }

    /** @param list<string> $periods intitulés des créneaux de ce domaine */
    public function on(\DateTimeImmutable $day, Area $area, array $periods): TimeRange
    {
        if (null === $this->start || null === $this->end) {
            $schedule = DaySchedule::of($area, $day, $periods);

            return new TimeRange($day->setTimestamp($schedule->start), $day->setTimestamp($schedule->end()));
        }

        return new TimeRange($day->setTime(...$this->start), $day->setTime(...$this->end));
    }
}
