<?php

declare(strict_types=1);

namespace App\Planning;

/** Où montrer une information : les valeurs sont celles des réglages « display_… ». Toute autre valeur la masque. */
enum BookingPlacement: int
{
    case Cell = 1;
    case Tooltip = 2;
}
