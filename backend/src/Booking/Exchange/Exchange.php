<?php

declare(strict_types=1);

namespace App\Booking\Exchange;

use App\Booking\Booking;
use App\Booking\Editing\TimeRange;

/** Deux réservations qui prennent chacune la ressource et l'heure de début de l'autre, en gardant leur durée. */
final readonly class Exchange
{
    public TimeRange $firstRange;
    public TimeRange $secondRange;

    public function __construct(public Booking $first, public Booking $second, \DateTimeZone $timezone)
    {
        $this->firstRange = self::range($second->start(), $first->end() - $first->start(), $timezone);
        $this->secondRange = self::range($first->start(), $second->end() - $second->start(), $timezone);
    }

    public function isInOneRoom(): bool
    {
        return $this->first->room() === $this->second->room();
    }

    /** Sur une même ressource, les nouvelles places ne doivent pas empiéter l'une sur l'autre. */
    public function overlapsItself(): bool
    {
        return $this->isInOneRoom() && $this->firstRange->start < $this->secondRange->end && $this->secondRange->start < $this->firstRange->end;
    }

    private static function range(int $start, int $seconds, \DateTimeZone $timezone): TimeRange
    {
        $at = static fn (int $time): \DateTimeImmutable => (new \DateTimeImmutable('@'.$time))->setTimezone($timezone);

        return new TimeRange($at($start), $at($start + $seconds));
    }
}
