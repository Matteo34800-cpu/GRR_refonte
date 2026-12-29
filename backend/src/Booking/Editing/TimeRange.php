<?php

declare(strict_types=1);

namespace App\Booking\Editing;

use App\Booking\Booking;

/** Début et fin exacts d'une réservation. */
final readonly class TimeRange
{
    public function __construct(public \DateTimeImmutable $start, public \DateTimeImmutable $end)
    {
    }

    /** Les mêmes heures un autre jour. */
    public function on(\DateTimeImmutable $day): self
    {
        $shift = $this->start->setTime(0, 0)->diff($day);

        return new self($this->start->add($shift), $this->end->add($shift));
    }

    public function overlaps(Booking $booking): bool
    {
        return $booking->start() < $this->end->getTimestamp() && $booking->end() > $this->start->getTimestamp();
    }

    public function seconds(): int
    {
        return $this->end->getTimestamp() - $this->start->getTimestamp();
    }
}
