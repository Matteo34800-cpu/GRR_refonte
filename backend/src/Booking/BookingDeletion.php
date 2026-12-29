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
        $deletable = $this->deletable($booking, $scope, $user, $access);
        $this->remove($deletable, $user);

        return \count($deletable);
    }

    /** @return list<Booking> dans l'ordre du temps */
    public function deletable(Booking $booking, DeletionScope $scope, ?User $user, UserAccess $access): array
    {
        return array_values(array_filter(
            $this->concernedBy($booking, $scope),
            fn (Booking $candidate): bool => $this->rules->canDelete($user, $access, $candidate),
        ));
    }

    /**
     * Supprime ces réservations sans vérifier les droits.
     *
     * @param list<Booking> $bookings
     */
    public function remove(array $bookings, ?User $user, DeletionCause $cause = DeletionCause::Requested): void
    {
        if ([] === $bookings) {
            return;
        }
        $this->entityManager->wrapInTransaction(function () use ($bookings, $user, $cause): void {
            foreach ($bookings as $booking) {
                $booking->delete();
                $this->history->add($booking, BookingAction::Deleted, $user, DeletionCause::NotConfirmed === $cause ? 'Délai de confirmation est dépassé' : '');
                $this->connection->delete($this->tables->name('entry_moderate'), ['id' => $booking->id()]);
                $this->connection->delete($this->tables->name('participants'), ['idresa' => $booking->id()]);
            }
        });
        $this->events->dispatch(new BookingsDeleted($bookings, $user, $cause));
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
