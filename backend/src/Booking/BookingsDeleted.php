<?php

declare(strict_types=1);

namespace App\Booking;

use App\User\User;

/** Émis après une suppression, pour prévenir les personnes concernées ou d'autres applications. */
final readonly class BookingsDeleted
{
    /** @param non-empty-list<Booking> $bookings */
    public function __construct(public array $bookings, public ?User $by, public DeletionCause $cause = DeletionCause::Requested)
    {
    }
}
