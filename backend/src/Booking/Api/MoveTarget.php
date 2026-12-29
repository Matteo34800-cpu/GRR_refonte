<?php

declare(strict_types=1);

namespace App\Booking\Api;

final readonly class MoveTarget
{
    public function __construct(
        /** Null pour la garder. */
        public ?int $room = null,
    ) {
    }
}
