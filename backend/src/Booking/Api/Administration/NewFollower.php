<?php

declare(strict_types=1);

namespace App\Booking\Api\Administration;

final readonly class NewFollower
{
    public function __construct(
        public string $login,
    ) {
    }
}
