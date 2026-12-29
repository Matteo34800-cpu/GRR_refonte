<?php

declare(strict_types=1);

namespace App\Module;

use App\Booking\Booking;

interface ObservesBookings extends Module
{
    /** Une série n'est annoncée qu'une fois, par sa première réservation touchée. Une erreur ici ne bloque jamais la réservation. */
    public function onBookingChange(Booking $booking, BookingChange $change): void;
}
