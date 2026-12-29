<?php

declare(strict_types=1);

namespace App\Booking;

use App\Access\UserAccess;
use App\Shared\Database\Tables;
use App\User\User;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Psr\EventDispatcher\EventDispatcherInterface;

final readonly class BookingDeletion
{
    public function __construct(
        private BookingRepository $bookings,
        private BookingRules $rules,
        private BookingHistory $history,
        private EntityManagerInterface $entityManager,
        private Connection $connection,
        private Tables $tables,
        private EventDispatcherInterface $events,
    ) {
    }

    /**
     * Supprime la réservation ou sa série. Dans une série, celles que la personne ne peut pas supprimer, souvent parce qu'elles sont passées, sont gardées.
     *
     * @return int nombre de réservations supprimées
     */
    public function delete(Booking $booking, DeletionScope $scope, ?User $user, UserAccess $access): int
    {
        $deletable = array_values(array_filter(
            $this->concernedBy($booking, $scope),
            fn (Booking $candidate): bool => $this->rules->canDelete($user, $access, $candidate),
        ));
        $this->entityManager->wrapInTransaction(function () use ($deletable, $user): void {
            foreach ($deletable as $booking) {
                $booking->delete();
                $this->history->add($booking, BookingAction::Deleted, $user);
                $this->connection->delete($this->tables->name('entry_moderate'), ['id' => $booking->id()]);
                $this->connection->delete($this->tables->name('participants'), ['idresa' => $booking->id()]);
            }
        });
        if ([] !== $deletable) {
            $this->events->dispatch(new BookingsDeleted($deletable, $user));
        }

        return \count($deletable);
    }

    /** @return list<Booking> */
    private function concernedBy(Booking $booking, DeletionScope $scope): array
    {
        if (DeletionScope::Single === $scope || null === $booking->seriesId()) {
            return [$booking];
        }
        $series = $this->bookings->ofSeries($booking->seriesId());

        return DeletionScope::Series === $scope
            ? $series
            : array_values(array_filter($series, static fn (Booking $other): bool => $other->start() > $booking->start()));
    }
}
