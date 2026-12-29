<?php

declare(strict_types=1);

namespace App\Booking\Api;

/** Bord d'une réservation étiré à la souris. La valeur sert dans l'API. */
enum Edge: string
{
    case Start = 'start';
    case End = 'end';
}
