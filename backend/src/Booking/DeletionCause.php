<?php

declare(strict_types=1);

namespace App\Booking;

enum DeletionCause
{
    case Requested;
    /** De nouvelles réservations prennent leur place : la série vient d'être modifiée. */
    case Replaced;
    /** Une réservation « sous réserve » n'a pas été confirmée à temps. */
    case NotConfirmed;
    /** L'administrateur ferme la journée. Il est averti que personne ne sera prévenu. */
    case DayClosed;
}
