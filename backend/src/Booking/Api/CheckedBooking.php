<?php

declare(strict_types=1);

namespace App\Booking\Api;

final readonly class CheckedBooking
{
    public function __construct(
        /** Réservation que l'on modifie, ou null pour une nouvelle. */
        public ?int $id = null,
    ) {
    }
}
