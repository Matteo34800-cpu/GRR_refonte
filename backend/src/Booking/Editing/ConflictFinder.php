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
        return array_merge(...array_map(fn (Room $room): array => array_values(array_filter(
            $this->nearby($submission, $room),
            static fn (Booking $booking): bool => self::any($submission->occurrences, static fn (TimeRange $occurrence): bool => $occurrence->overlaps($booking)),
        )), $submission->rooms));
    }

    /** @return list<TimeRange> occurrences qui ne gênent aucune réservation de cette ressource */
    public function freeOccurrences(Submission $submission, Room $room): array
    {
        $nearby = $this->nearby($submission, $room);

        return array_values(array_filter(
            $submission->occurrences,
            static fn (TimeRange $occurrence): bool => !self::any($nearby, static fn (Booking $booking): bool => $occurrence->overlaps($booking)),
        ));
    }

    /** @return list<Booking> réservations posées entre le début et la fin de la série, lues en une fois */
    private function nearby(Submission $submission, Room $room): array
    {
        $first = $submission->occurrences[0];
        $last = $submission->occurrences[\count($submission->occurrences) - 1];

        return array_values(array_filter(
            $this->bookings->between([$room], $first->start->getTimestamp(), $last->end->getTimestamp()),
            static fn (Booking $booking): bool => !\in_array($booking, $submission->freed, true),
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

    /**
     * @template T
     *
     * @param list<T>           $items
     * @param callable(T): bool $matches
     */
    private static function any(array $items, callable $matches): bool
    {
        foreach ($items as $item) {
            if ($matches($item)) {
                return true;
            }
        }

        return false;
    }
}
