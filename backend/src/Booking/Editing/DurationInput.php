<?php

declare(strict_types=1);

namespace App\Booking\Editing;

final readonly class DurationInput
{
    public function __construct(public float $count, public DurationUnit $unit)
    {
    }

    public function seconds(): int
    {
        return (int) round($this->count * $this->unit->seconds());
    }
}
