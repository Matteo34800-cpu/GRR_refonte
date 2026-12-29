<?php

declare(strict_types=1);

namespace App\Booking\Editing;

use App\Booking\Booking;
use App\Booking\BookingRepository;
use App\Booking\BookingRules;
use App\Booking\BookingTime;
use App\Resource\Room;
use App\Shared\Api\ApiProblem;

/** Cherche les réservations qui occupent déjà la place demandée. */
final readonly class ConflictFinder
{
    public function __construct(private BookingRepository $bookings, private BookingRules $rules, private BookingTime $time)
    {
    }

    /** @return list<Booking> */
    public function find(Submission $submission): array
    {
        $range = $submission->range;

        return array_merge(...array_map(
            fn (Room $room): array => $this->bookings->overlapping($room, $range->start->getTimestamp(), $range->end->getTimestamp(), $submission->existing),
            $submission->rooms,
        ));
    }

    public function refuse(Submission $submission): void
    {
        $conflicts = $this->find($submission);
        if ([] !== $conflicts) {
            throw new ApiProblem(409, 'sched_conflict', details: ['conflicts' => array_map(fn (Booking $booking): array => $this->describe($booking, $submission), $conflicts), 'canOverride' => $this->canOverride($submission)]);
        }
    }

    public function canOverride(Submission $submission): bool
    {
        foreach ($submission->rooms as $room) {
            if (!$this->rules->canOverrideConflicts($submission->access, $room)) {
                return false;
            }
        }

        return true;
    }

    /** @return array<string, mixed> le titre n'est donné qu'à ceux qui peuvent ouvrir la fiche */
    private function describe(Booking $booking, Submission $submission): array
    {
        $room = $booking->room();
        $canOpen = $this->rules->canOpen($submission->user, $submission->access, $booking);

        return [
            'id' => $canOpen ? $booking->id() : null,
            'title' => $canOpen ? $booking->title() : null,
            'start' => $this->time->start($booking->start(), $room->area()),
            'roomId' => $room->id(),
            'areaId' => $room->area()->id(),
        ];
    }
}
