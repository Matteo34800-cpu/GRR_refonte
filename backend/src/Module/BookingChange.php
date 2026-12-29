<?php

declare(strict_types=1);

namespace App\Module;

/** Ce qui vient d'arriver à une réservation. */
enum BookingChange
{
    case Created;
    case Changed;
    case Accepted;
    case Refused;
    case Deleted;
}
