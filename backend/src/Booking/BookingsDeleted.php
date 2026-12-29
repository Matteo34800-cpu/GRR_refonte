<?php

declare(strict_types=1);

namespace App\Booking;

use App\User\User;

/** Émis après une suppression, pour prévenir les personnes concernées ou d'autres applications. */
final readonly class BookingsDeleted
{
    /**
     * @param non-empty-list<Booking> $bookings
     * @param bool                    $areReplaced de nouvelles réservations prennent leur place : la série vient d'être modifiée
     */
    public function __construct(public array $bookings, public ?User $by, public bool $areReplaced = false)
    {
    }
}
