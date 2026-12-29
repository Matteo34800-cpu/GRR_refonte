<?php

declare(strict_types=1);

namespace App\Booking\Api\Administration;

final readonly class MergeTarget
{
    public function __construct(
        /** Type que prennent les réservations. */
        public int $into,
    ) {
    }
}
