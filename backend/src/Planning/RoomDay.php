<?php

declare(strict_types=1);

namespace App\Planning;

use App\Booking\Booking;

/** Place les réservations d'une ressource sur les créneaux d'une journée. */
final readonly class RoomDay
{
    /**
     * @param list<array{booking: Booking, firstSlot: int, slotCount: int}> $blocks
     * @param list<int>                                                     $freeSlots numéros des créneaux libres
     */
    private function __construct(public array $blocks, public array $freeSlots)
    {
    }

    /** @param iterable<Booking> $bookings triées par heure de début */
    public static function arrange(iterable $bookings, DaySchedule $schedule): self
    {
        // Une réservation occupe en entier les créneaux qu'elle entame. Si deux se partagent un créneau, il revient à la seconde.
        $owners = [];
        foreach ($bookings as $booking) {
            $first = max(0, (int) floor(($booking->start() - $schedule->start) / $schedule->slotSeconds));
            $end = min(\count($schedule->slots), (int) ceil(($booking->end() - $schedule->start) / $schedule->slotSeconds));
            for ($slot = $first; $slot < $end; ++$slot) {
                $owners[$slot] = $booking;
            }
        }

        $blocks = [];
        $freeSlots = [];
        foreach (array_keys($schedule->slots) as $slot) {
            $booking = $owners[$slot] ?? null;
            $last = array_key_last($blocks);
            if (null === $booking) {
                $freeSlots[] = $slot;
            } elseif (null !== $last && $blocks[$last]['booking'] === $booking && $blocks[$last]['firstSlot'] + $blocks[$last]['slotCount'] === $slot) {
                ++$blocks[$last]['slotCount'];
            } else {
                $blocks[] = ['booking' => $booking, 'firstSlot' => $slot, 'slotCount' => 1];
            }
        }

        return new self($blocks, $freeSlots);
    }
}
