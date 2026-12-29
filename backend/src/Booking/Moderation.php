<?php

declare(strict_types=1);

namespace App\Booking;

use App\Access\AccessLevel;
use App\Access\UserAccess;
use App\Resource\Room;
use App\User\User;
use Doctrine\ORM\EntityManagerInterface;
use Psr\EventDispatcher\EventDispatcherInterface;

/** Réservations posées dans une ressource modérée, qui attendent l'accord d'un gestionnaire. */
final readonly class Moderation
{
    public function __construct(
        private BookingRepository $bookings,
        private ModerationDecisions $decisions,
        private BookingHistory $history,
        private EntityManagerInterface $entityManager,
        private EventDispatcherInterface $events,
    ) {
    }

    /** Cette personne modère-t-elle au moins une ressource ? */
    public function isOpenTo(UserAccess $access): bool
    {
        return $access->highestLevel()->atLeast(AccessLevel::RoomManager);
    }

    public function canModerate(UserAccess $access, Booking $booking): bool
    {
        return $access->levelOn($booking->room())->atLeast(AccessLevel::RoomManager);
    }

    /** Dans une ressource modérée, tout ce que fait un simple utilisateur est à valider, même une modification. */
    public function stateAfterChange(UserAccess $access, Room $room, ?Booking $existing): ModerationState
    {
        return match (true) {
            !$room->isModerated() => ModerationState::None,
            !$access->levelOn($room)->atLeast(AccessLevel::RoomManager) => ModerationState::Pending,
            default => $existing?->moderation() ?? ModerationState::None,
        };
    }

    /** @return list<Booking> réservations que cette personne peut accepter ou refuser */
    public function pending(UserAccess $access): array
    {
        if (!$this->isOpenTo($access)) {
            return [];
        }

        return array_values(array_filter($this->bookings->awaitingModeration(), fn (Booking $booking): bool => $this->canModerate($access, $booking)));
    }

    /** @return list<Booking> réservations de la même série encore en attente, celle-ci comprise */
    public function pendingInSeriesOf(Booking $booking): array
    {
        if (null === $booking->seriesId()) {
            return [$booking];
        }

        return array_values(array_filter($this->bookings->ofSeries($booking->seriesId()), static fn (Booking $other): bool => $other->awaitsModeration()));
    }

    /**
     * Accepte ou refuse, sans vérifier les droits. Une réservation refusée est supprimée ; celles qui n'attendent plus de décision sont laissées telles quelles.
     *
     * @param list<Booking> $bookings
     *
     * @return int nombre de réservations modérées
     */
    public function decide(array $bookings, bool $isAccepted, User $moderator, string $reason = ''): int
    {
        $pending = array_values(array_filter($bookings, static fn (Booking $booking): bool => $booking->awaitsModeration() && !$booking->isDeleted()));
        if ([] === $pending) {
            return 0;
        }
        $this->entityManager->wrapInTransaction(function () use ($pending, $isAccepted, $moderator, $reason): void {
            foreach ($pending as $booking) {
                $booking->moderate($isAccepted ? ModerationState::Accepted : ModerationState::Refused);
                $this->entityManager->flush();
                $this->decisions->record($booking, $moderator, $reason);
                $this->history->add($booking, BookingAction::Moderated, $moderator, $isAccepted ? 'Réservation validée' : 'Réservation refusée');
                if (!$isAccepted) {
                    $booking->delete();
                    $this->history->add($booking, BookingAction::Deleted, $moderator);
                }
            }
        });
        $this->events->dispatch(new BookingsModerated($pending, $isAccepted, $reason, $moderator));

        return \count($pending);
    }
}
