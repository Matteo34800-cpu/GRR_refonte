<?php

declare(strict_types=1);

namespace App\Booking;

use App\Shared\Database\Tables;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;

/** Efface toutes les réservations de ressources, sans prévenir personne : la ressource disparaît, ou ses horaires n'ont plus le même sens. */
final readonly class BookingPurge
{
    public function __construct(private Connection $connection, private Tables $tables, private Attachments $attachments)
    {
    }

    /** @param list<int> $roomIds */
    public function ofRooms(array $roomIds): void
    {
        if ([] === $roomIds) {
            return;
        }
        $this->attachments->removeAllOf($roomIds);
        $rooms = [$roomIds];
        $types = [ArrayParameterType::INTEGER];
        $bookings = "SELECT id FROM {$this->tables->name('entry')} WHERE room_id IN (?)";
        $this->connection->executeStatement("DELETE FROM {$this->tables->name('participants')} WHERE idresa IN ($bookings)", $rooms, $types);
        foreach (['entry', 'entry_moderate', 'repeat'] as $table) {
            $this->connection->executeStatement("DELETE FROM {$this->tables->name($table)} WHERE room_id IN (?)", $rooms, $types);
        }
    }
}
