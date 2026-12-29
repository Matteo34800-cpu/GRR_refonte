<?php

declare(strict_types=1);

namespace App\Booking;

use App\User\User;

/** Émis après une décision de modération, pour prévenir les personnes concernées ou d'autres applications. */
final readonly class BookingsModerated
{
    /** @param non-empty-list<Booking> $bookings les réservations refusées sont déjà supprimées */
    public function __construct(public array $bookings, public bool $isAccepted, public string $reason, public User $by)
    {
    }
}
