<?php

declare(strict_types=1);

namespace App\Booking;

use App\Shared\Database\Tables;
use Doctrine\DBAL\Connection;

/** L'ancienne version relit le contenu d'une série dans sa propre table : il y est copié depuis une de ses réservations. */
final readonly class SeriesContent
{
    private const COLUMNS = ['create_by', 'beneficiaire', 'beneficiaire_ext', 'name', 'type', 'description', 'overload_desc', 'courrier', 'nbparticipantmax'];

    public function __construct(private Connection $connection, private Tables $tables)
    {
    }

    public function copy(Booking $booking, BookingSeries $series): void
    {
        $this->connection->executeStatement(\sprintf(
            'UPDATE %s series JOIN %s booking ON booking.id = ? SET %s WHERE series.id = ?',
            $this->tables->name('repeat'),
            $this->tables->name('entry'),
            implode(', ', array_map(static fn (string $column): string => "series.$column = booking.$column", self::COLUMNS)),
        ), [$booking->id(), $series->id()]);
    }
}
