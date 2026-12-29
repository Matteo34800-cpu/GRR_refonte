<?php

declare(strict_types=1);

namespace App\Booking;

enum ModerationState: int
{
    case None = 0;
    case Pending = 1;
    case Accepted = 2;
    case Refused = 3;
}
