<?php

declare(strict_types=1);

namespace App\Booking\Api;

final readonly class StretchedEdge
{
    public function __construct(
        public Edge $edge,
    ) {
    }
}
