<?php

declare(strict_types=1);

namespace App\BookingRequest\Api;

final readonly class RequestDecision
{
    public function __construct(
        public bool $isAccepted,
        public string $reason = '',
    ) {
    }
}
