<?php

declare(strict_types=1);

namespace App\Booking;

/** Actions gardées dans l'historique des réservations, avec les numéros de l'ancienne version. */
enum BookingAction: int
{
    case Created = 1;
    case Changed = 2;
    case Moderated = 3;
    case Participation = 4;
    case Deleted = 5;
    case Moved = 6;
    case Borrowing = 7;
    case MailSent = 8;
    case Exchanged = 9;

    public function key(): string
    {
        return lcfirst($this->name);
    }
}
