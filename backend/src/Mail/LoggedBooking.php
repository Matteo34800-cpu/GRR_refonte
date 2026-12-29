<?php

declare(strict_types=1);

namespace App\Mail;

/** Réservation dont parle un mail, pour le retrouver dans l'historique. */
final readonly class LoggedBooking
{
    /** @param int $recipient à quel titre le mail est reçu */
    public function __construct(public int $id, public int $recipient)
    {
    }
}
