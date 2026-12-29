<?php

declare(strict_types=1);

namespace App\Booking;

enum DeletionScope: string
{
    case Single = 'single';
    case Series = 'series';
    /** Les réservations de la série qui commencent après celle-ci, sans elle. */
    case Following = 'following';
}
