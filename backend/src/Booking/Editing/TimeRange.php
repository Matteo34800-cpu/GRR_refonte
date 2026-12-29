<?php

declare(strict_types=1);

namespace App\Booking\Editing;

/** Début et fin exacts d'une réservation. */
final readonly class TimeRange
{
    public function __construct(public \DateTimeImmutable $start, public \DateTimeImmutable $end)
    {
    }

    public function seconds(): int
    {
        return $this->end->getTimestamp() - $this->start->getTimestamp();
    }
}
