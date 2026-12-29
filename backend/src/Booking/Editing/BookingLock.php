<?php

declare(strict_types=1);

namespace App\Booking\Editing;

use App\Shared\Api\ApiProblem;
use App\Shared\Database\Tables;
use Doctrine\DBAL\Connection;

/** Une seule réservation est enregistrée à la fois : deux personnes ne peuvent pas prendre la même place en même temps. */
final readonly class BookingLock
{
    private const TIMEOUT_SECONDS = 20;

    public function __construct(private Connection $connection, private Tables $tables)
    {
    }

    /**
     * @template T
     *
     * @param callable(): T $operation
     *
     * @return T
     */
    public function during(callable $operation): mixed
    {
        // Même nom de verrou que l'ancienne version, qui peut servir sur la même base
        $name = $this->tables->name('entry');
        if (1 !== (int) $this->connection->fetchOne('SELECT GET_LOCK(?, ?)', [$name, self::TIMEOUT_SECONDS])) {
            throw new ApiProblem(503, 'failed_to_acquire');
        }
        try {
            return $operation();
        } finally {
            $this->connection->fetchOne('SELECT RELEASE_LOCK(?)', [$name]);
        }
    }
}
