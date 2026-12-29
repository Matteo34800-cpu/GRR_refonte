<?php

declare(strict_types=1);

namespace App\Booking\Api\Administration;

final readonly class AlwaysConfirms
{
    public function __construct(
        /** Prévenir toujours l'auteur d'une réservation. */
        public bool $alwaysConfirms,
    ) {
    }
}
