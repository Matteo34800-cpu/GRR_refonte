<?php

declare(strict_types=1);

namespace App\Booking\Api\Administration;

final readonly class FollowedMails
{
    public function __construct(
        public bool $onEachBooking,
        public bool $weekly,
    ) {
    }
}
