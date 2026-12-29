<?php

declare(strict_types=1);

namespace App\Booking\Editing;

use App\Access\UserAccess;
use App\Booking\Booking;
use App\Booking\BookingAction;
use App\Booking\BookingHistory;
use App\Booking\BookingRepository;
use App\Booking\BookingRules;
use App\Booking\BookingSaved;
use App\Booking\BookingTime;
use App\Booking\Moderation;
use App\Resource\Room;
use App\Shared\Api\ApiProblem;
use App\User\User;
use Doctrine\ORM\EntityManagerInterface;
use Psr\EventDispatcher\EventDispatcherInterface;

/** Déplace ou étire une réservation depuis un planning, sans toucher au reste de son contenu. */
final readonly class BookingMover
{
    public function __construct(
        private BookingRepository $bookings,
        private BookingRules $rules,
        private PlaceChecks $places,
        private Moderation $moderation,
        private BookingHistory $history,
        private BookingTime $time,
        private BookingLock $lock,
        private EntityManagerInterface $entityManager,
        private EventDispatcherInterface $events,
    ) {
    }

    public function move(Booking $booking, Room $room, TimeRange $range, User $user, UserAccess $access): void
    {
        $this->lock->during(function () use ($booking, $room, $range, $user, $access): void {
            $this->verify($booking, $room, $range, $user, $access);
            $previousRoom = $booking->room();
            $changes = new BookingChanges($booking, $this->time);
            $booking->move($room, $range->start, $range->end);
            if ('' === $changes->toHtml()) {
                return;
            }
            $booking->changeAlone();
            $booking->moderate($this->moderation->stateAfterChange($access, $room, $booking));
            $this->entityManager->wrapInTransaction(fn () => $this->history->add($booking, BookingAction::Changed, $user, $changes->toHtml()));
            $this->events->dispatch(new BookingSaved($booking, BookingAction::Changed, $user, true, $previousRoom));
        });
    }

    private function verify(Booking $booking, Room $room, TimeRange $range, User $user, UserAccess $access): void
    {
        if (!$this->rules->canChange($user, $access, $booking)) {
            throw new ApiProblem(403, 'norights');
        }
        // Un autre domaine peut avoir d'autres créneaux et d'autres champs : il faut passer par le formulaire
        if ($room->area() !== $booking->room()->area()) {
            throw new ApiProblem(400, 'invalid_parameters');
        }
        if (!$this->rules->isOpenTo($access, $room)) {
            throw new ApiProblem(403, 'booking_room_out');
        }
        if ($range->seconds() <= 0) {
            throw new ApiProblem(422, 'error_end_date');
        }
        $this->places->verifyOpening($range, $room->area());
        $this->places->verifyDelays($range, $room, $access, isChanged: true);
        $this->places->verifyConfirmation($range, $room, $booking->confirmBefore());
        foreach ($this->bookings->between([$room], $range->start->getTimestamp(), $range->end->getTimestamp()) as $other) {
            if ($other !== $booking && $range->overlaps($other)) {
                throw new ApiProblem(409, 'reservation_impossible');
            }
        }
    }
}
