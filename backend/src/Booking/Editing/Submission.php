<?php

declare(strict_types=1);

namespace App\Booking\Editing;

use App\Access\UserAccess;
use App\Booking\Booking;
use App\Resource\Area;
use App\Resource\Room;
use App\User\User;

/** Une saisie rattachée aux ressources, aux horaires et à la personne qu'elle concerne. */
final readonly class Submission
{
    /** @param non-empty-list<Room> $rooms ressources d'un même domaine */
    public function __construct(
        public BookingInput $input,
        public array $rooms,
        public TimeRange $range,
        public ?Booking $existing,
        public User $user,
        public UserAccess $access,
    ) {
    }

    public function area(): Area
    {
        return $this->rooms[0]->area();
    }

    /** Une modification porte sur la première ressource ; chaque ressource de plus donne une nouvelle réservation. */
    public function existingIn(Room $room): ?Booking
    {
        return $room === $this->rooms[0] ? $this->existing : null;
    }
}
