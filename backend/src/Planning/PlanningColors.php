<?php

declare(strict_types=1);

namespace App\Planning;

use App\Booking\Booking;
use App\Booking\BookingTypeRepository;
use App\Resource\Color;
use App\Resource\RoomRepository;

/** Couleurs des réservations : celle de la ressource si elle en a une, sinon celle du type. */
final readonly class PlanningColors
{
    public function __construct(private BookingTypeRepository $types, private RoomRepository $rooms)
    {
    }

    /** Clé de couleur d'une réservation : la lettre de son type, ou « R » suivi du numéro de la ressource. */
    public static function keyOf(Booking $booking): string
    {
        return $booking->room()->color() ? 'R'.$booking->room()->id() : $booking->typeLetter();
    }

    /** @return array<string, Color> */
    public function all(): array
    {
        $colors = [];
        foreach ($this->types->byLetter() as $letter => $type) {
            $colors[$letter] = $type->color();
        }
        foreach ($this->rooms->findBy(['hasOwnColor' => true]) as $room) {
            if ($color = $room->color()) {
                $colors['R'.$room->id()] = $color;
            }
        }

        return $colors;
    }
}
