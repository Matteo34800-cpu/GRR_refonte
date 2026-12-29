<?php

declare(strict_types=1);

namespace App\Booking;

use App\Shared\Database\Tables;
use App\User\User;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;

final readonly class Participants
{
    public function __construct(private Connection $connection, private Tables $tables)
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
