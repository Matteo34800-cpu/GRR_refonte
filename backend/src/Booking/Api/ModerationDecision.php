<?php

declare(strict_types=1);

namespace App\Booking\Api;

use App\Shared\Validation\ListOf;

final readonly class ModerationDecision
{
    public function __construct(
        public bool $isAccepted,
        /** @var list<int> */
        #[ListOf('int')]
        public array $bookingIds = [],
        /** Étend la décision aux réservations des mêmes séries qui sont encore en attente. */
        public bool $wholeSeries = false,
        public string $reason = '',
    ) {
    }
}
