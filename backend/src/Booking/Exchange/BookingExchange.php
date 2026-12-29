<?php

declare(strict_types=1);

namespace App\Booking\Exchange;

use App\Access\UserAccess;
use App\Booking\Booking;
use App\Booking\BookingAction;
use App\Booking\BookingHistory;
use App\Booking\BookingRepository;
use App\Booking\BookingRules;
use App\Booking\BookingSaved;
use App\Booking\BookingTime;
use App\Booking\Editing\BookingLock;
use App\Booking\Editing\PlaceChecks;
use App\Booking\Editing\TimeRange;
use App\Booking\Moderation;
use App\Resource\Room;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\User\User;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Psr\EventDispatcher\EventDispatcherInterface;

/** Échange la place de deux réservations. */
final readonly class BookingExchange
{
    public function __construct(
        private BookingRepository $bookings,
        private BookingRules $rules,
        private PlaceChecks $places,
        private Moderation $moderation,
        private BookingHistory $history,
        private BookingTime $time,
        private BookingLock $lock,
        private Settings $settings,
        private ClockInterface $clock,
        private EntityManagerInterface $entityManager,
        private EventDispatcherInterface $events,
    ) {
    }

    /** @return list<Exchange> échanges possibles avec cette réservation */
    public function possibleWith(Booking $booking, User $user, UserAccess $access): array
    {
        $this->verifyBase($booking, $user, $access);
        $others = $this->unfinished();
        $exchanges = [];
        foreach ($others as $other) {
            $exchange = new Exchange($booking, $other, $this->settings->timezone());
            if ($this->isPossible($exchange, $others, $user, $access)) {
                $exchanges[] = $exchange;
            }
        }

        return $exchanges;
    }

    /** @throws ApiProblem si l'échange n'est pas possible */
    public function prepare(Booking $booking, int $otherId, User $user, UserAccess $access): Exchange
    {
        $this->verifyBase($booking, $user, $access);
        $other = $this->bookings->find($otherId);
        $exchange = null === $other || $other->isDeleted() ? null : new Exchange($booking, $other, $this->settings->timezone());
        if (null === $exchange || !$this->isPossible($exchange, $this->unfinished(), $user, $access)) {
            throw new ApiProblem(422, 'swap_entry_impossible');
        }

        return $exchange;
    }

    public function perform(Booking $booking, int $otherId, User $user, UserAccess $access): void
    {
        $this->lock->during(function () use ($booking, $otherId, $user, $access): void {
            $exchange = $this->prepare($booking, $otherId, $user, $access);
            [$first, $second] = [$exchange->first, $exchange->second];
            [$firstRoom, $secondRoom] = [$first->room(), $second->room()];
            $this->entityManager->wrapInTransaction(function () use ($exchange, $first, $second, $firstRoom, $secondRoom, $user, $access): void {
                $firstLog = $this->describe($first, $second, $secondRoom, $exchange->firstRange);
                $secondLog = $this->describe($second, $first, $firstRoom, $exchange->secondRange);
                $this->move($first, $secondRoom, $exchange->firstRange, $access);
                $this->move($second, $firstRoom, $exchange->secondRange, $access);
                $this->history->add($first, BookingAction::Exchanged, $user, $firstLog);
                $this->history->add($second, BookingAction::Exchanged, $user, $secondLog);
            });
            $this->events->dispatch(new BookingSaved($first, BookingAction::Changed, $user, true, $firstRoom));
            $this->events->dispatch(new BookingSaved($second, BookingAction::Changed, $user, true, $secondRoom));
        });
    }

    private function verifyBase(Booking $booking, User $user, UserAccess $access): void
    {
        if (!$this->settings->bool('fct_echange_resa')) {
            throw new ApiProblem(403, 'norights');
        }
        if (!$this->rules->mayChange($user, $access, $booking)) {
            throw new ApiProblem(403, 'swap_entry_refus_modification');
        }
        if (!$this->rules->isUpcoming($booking)) {
            throw new ApiProblem(422, 'swap_entry_passe');
        }
        if (!$this->rules->canChange($user, $access, $booking)) {
            throw new ApiProblem(422, 'swap_entry_refus_delai');
        }
    }

    /** @param list<Booking> $unfinished toutes les réservations qui peuvent gêner */
    private function isPossible(Exchange $exchange, array $unfinished, User $user, UserAccess $access): bool
    {
        [$first, $second] = [$exchange->first, $exchange->second];

        return $first !== $second
            && $this->rules->isUpcoming($second)
            && !($exchange->isInOneRoom() && $first->start() === $second->start())
            // Des heures et des créneaux intitulés ne se mélangent pas
            && $first->room()->area()->usesPeriods() === $second->room()->area()->usesPeriods()
            && $this->rules->isOpenTo($access, $second->room())
            && $this->rules->canOpen($user, $access, $second)
            && $this->rules->canChange($user, $access, $second)
            && !$exchange->overlapsItself()
            && $this->canPlace($second->room(), $exchange->firstRange, $exchange, $unfinished, $access)
            && $this->canPlace($first->room(), $exchange->secondRange, $exchange, $unfinished, $access)
            && ($exchange->isInOneRoom() || $this->rules->isUnderQuota($user, $access, $second->room()));
    }

    /** @param list<Booking> $unfinished */
    private function canPlace(Room $room, TimeRange $range, Exchange $exchange, array $unfinished, UserAccess $access): bool
    {
        foreach ($unfinished as $booking) {
            if ($booking->room() === $room && $booking !== $exchange->first && $booking !== $exchange->second && $range->overlaps($booking)) {
                return false;
            }
        }
        try {
            $this->places->verifyOpening($range, $room->area());
            $this->places->verifyDelays($range, $room, $access, isChanged: false);
        } catch (ApiProblem) {
            return false;
        }

        return true;
    }

    private function move(Booking $booking, Room $room, TimeRange $range, UserAccess $access): void
    {
        $booking->move($room, $range->start, $range->end);
        $booking->changeAlone();
        $booking->moderate($this->moderation->stateAfterChange($access, $room, $booking));
    }

    /** @return list<Booking> */
    private function unfinished(): array
    {
        return $this->bookings->unfinished($this->clock->now()->getTimestamp());
    }

    private function describe(Booking $booking, Booking $other, Room $newRoom, TimeRange $newRange): string
    {
        $place = static fn (Room $room, \DateTimeInterface $start, \DateTimeInterface $end): string => \sprintf(
            '%s, %s - %s', htmlspecialchars($room->name()), $start->format('d/m/Y H:i'), $end->format('d/m/Y H:i'),
        );

        return \sprintf(
            "Échange avec la réservation n°%d (%s)<br>Avant l'échange : %s<br>Après l'échange : %s",
            $other->id(),
            htmlspecialchars($other->title()),
            $place($booking->room(), $this->time->local($booking->start()), $this->time->local($booking->end())),
            $place($newRoom, $newRange->start, $newRange->end),
        );
    }
}
