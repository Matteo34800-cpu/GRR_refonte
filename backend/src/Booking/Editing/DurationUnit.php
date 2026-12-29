<?php

declare(strict_types=1);

namespace App\Booking\Editing;

use App\Resource\Area;

enum DurationUnit: string
{
    /** Créneaux intitulés. */
    case Periods = 'periods';
    case Minutes = 'minutes';
    case Hours = 'hours';
    case Days = 'days';
    case Weeks = 'weeks';

    public function seconds(): int
    {
        return match ($this) {
            self::Periods, self::Minutes => 60,
            self::Hours => 3600,
            self::Days => 86400,
            self::Weeks => 604800,
        };
    }

    /**
     * Unités proposées dans un domaine : inutile de proposer des semaines si les réservations sont limitées à deux heures.
     *
     * @return list<self>
     */
    public static function offeredIn(Area $area): array
    {
        if ($area->usesPeriods()) {
            return [self::Periods, self::Days];
        }
        $units = [self::Minutes, self::Hours, self::Days, self::Weeks];
        $limit = $area->maxDuration() * self::Minutes->seconds();

        return $limit < 0 ? $units : array_values(array_filter($units, static fn (self $unit): bool => self::Minutes === $unit || $unit->seconds() <= $limit));
    }
}
