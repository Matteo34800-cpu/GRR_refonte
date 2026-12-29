<?php

declare(strict_types=1);

namespace App\Booking;

use App\User\User;

/** Émis après une création ou une modification, pour prévenir les personnes concernées ou d'autres applications. */
final readonly class BookingSaved
{
    /** @param BookingAction::Created|BookingAction::Changed $action */
    public function __construct(
        public Booking $booking,
        public BookingAction $action,
        public ?User $by,
        public bool $notifiesBeneficiary,
    ) {
    }
}
