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
    /**
     * @param non-empty-list<Room>      $rooms       ressources d'un même domaine
     * @param non-empty-list<TimeRange> $occurrences plusieurs pour une série
     * @param list<Booking>             $freed       réservations dont la place se libère : celle qu'on modifie, ou la série remplacée
     */
    public function __construct(
        public BookingInput $input,
        public array $rooms,
        public array $occurrences,
        public ?Booking $existing,
        public array $freed,
        public User $user,
        public UserAccess $access,
    ) {
    }

    public function area(): Area
    {
        return $this->rooms[0]->area();
    }

    public function isSeries(): bool
    {
        return null !== $this->input->repetition;
    }

    /** Une modification porte sur la première ressource ; chaque ressource de plus donne de nouvelles réservations. */
    public function existingIn(Room $room): ?Booking
    {
        return $room === $this->rooms[0] ? $this->existing : null;
    }

    /** @return list<Booking> */
    public function freedIn(Room $room): array
    {
        return $room === $this->rooms[0] ? $this->freed : [];
    }
}
