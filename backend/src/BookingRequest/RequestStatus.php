<?php

declare(strict_types=1);

namespace App\BookingRequest;

enum RequestStatus: int
{
    case Pending = 0;
    case Accepted = 1;
    case Refused = 2;
}
