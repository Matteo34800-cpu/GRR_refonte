<?php

declare(strict_types=1);

namespace App\Booking;

use App\Shared\Database\Tables;
use App\User\User;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;

/** Personnes inscrites aux réservations ouvertes à des participants. */
final readonly class Participants
{
    public function __construct(private Connection $connection, private Tables $tables, private BookingHistory $history)
    {
    }

    /**
     * @param list<int> $bookingIds
     *
     * @return array<int, int> nombre d'inscrits par réservation
     */
    public function count(array $bookingIds): array
    {
        return $this->countWhere('idresa IN (?)', [$bookingIds], [ArrayParameterType::INTEGER]);
    }

    /**
     * @param list<int> $bookingIds
     *
     * @return list<int> réservations auxquelles cette personne participe
     */
    public function bookingsJoinedBy(User $user, array $bookingIds): array
    {
        return array_keys($this->countWhere('idresa IN (?) AND beneficiaire = ?', [$bookingIds, $user->getUserIdentifier()], [ArrayParameterType::INTEGER]));
    }

    /** @return list<string> identifiants des inscrits, dans l'ordre d'inscription */
    public function of(Booking $booking): array
    {
        /** @var list<string> $logins */
        $logins = $this->connection->fetchFirstColumn(
            \sprintf('SELECT beneficiaire FROM %s WHERE idresa = ? ORDER BY id_participation', $this->tables->name('participants')),
            [$booking->id()],
        );

        return $logins;
    }

    /** @return bool faux si la réservation est complète */
    public function join(Booking $booking, User $user): bool
    {
        return $this->whileLocked($booking, function () use ($booking, $user): bool {
            $registered = $this->of($booking);
            if (\in_array($user->getUserIdentifier(), array_map(strtoupper(...), $registered), true)) {
                return true;
            }
            if (\count($registered) >= $booking->maxParticipants()) {
                return false;
            }
            $this->add($booking, $user->getUserIdentifier(), $user);
            $this->history->add($booking, BookingAction::Participation, $user, 'Participe');

            return true;
        });
    }

    public function leave(Booking $booking, User $user): void
    {
        if ($this->remove($booking, $user->getUserIdentifier()) > 0) {
            $this->history->add($booking, BookingAction::Participation, $user, 'Ne participe plus');
        }
    }

    /**
     * Remplace la liste des inscrits, dont le nombre doit déjà être vérifié.
     *
     * @param list<string> $logins
     */
    public function replace(Booking $booking, array $logins, User $by): void
    {
        $this->whileLocked($booking, function () use ($booking, $logins, $by): bool {
            $registered = $this->of($booking);
            foreach (array_diff($registered, $logins) as $login) {
                $this->remove($booking, $login);
            }
            foreach (array_diff($logins, $registered) as $login) {
                $this->add($booking, $login, $by);
            }

            return true;
        });
    }

    private function add(Booking $booking, string $login, User $by): void
    {
        $this->connection->insert($this->tables->name('participants'), ['idresa' => $booking->id(), 'cree_par' => $by->getUserIdentifier(), 'beneficiaire' => $login]);
    }

    private function remove(Booking $booking, string $login): int
    {
        return (int) $this->connection->delete($this->tables->name('participants'), ['idresa' => $booking->id(), 'beneficiaire' => $login]);
    }

    /**
     * Deux inscriptions simultanées ne doivent pas prendre la même dernière place.
     *
     * @param \Closure(): bool $change
     */
    private function whileLocked(Booking $booking, \Closure $change): bool
    {
        return $this->connection->transactional(function () use ($booking, $change): bool {
            $this->connection->fetchOne(\sprintf('SELECT id FROM %s WHERE id = ? FOR UPDATE', $this->tables->name('entry')), [$booking->id()]);

            return $change();
        });
    }

    /**
     * @param list<mixed>              $parameters
     * @param list<ArrayParameterType> $types
     *
     * @return array<int, int>
     */
    private function countWhere(string $condition, array $parameters, array $types): array
    {
        /** @var array<int, int> $counts */
        $counts = $this->connection->fetchAllKeyValue(
            \sprintf('SELECT idresa, COUNT(*) FROM %s WHERE %s GROUP BY idresa', $this->tables->name('participants'), $condition),
            $parameters,
            $types,
        );

        return $counts;
    }
}
