<?php

declare(strict_types=1);

namespace App\Booking;

use App\Shared\Database\Tables;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;

/** Efface d'un coup beaucoup de réservations, sans prévenir personne : leur ressource disparaît, ses horaires n'ont plus le même sens, ou elles sortent de la période ouverte. */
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

    /** Réservations et séries qui seraient effacées par « outsideOf ». */
    public function countOutsideOf(int $start, int $end): int
    {
        return (int) $this->connection->fetchOne("SELECT COUNT(*) FROM {$this->tables->name('entry')} WHERE end_time < ? OR start_time > ?", [$start, $end])
            + (int) $this->connection->fetchOne("SELECT COUNT(*) FROM {$this->tables->name('repeat')} WHERE end_date < ? OR start_time > ?", [$start, $end]);
    }

    /** Efface aussi les jours particuliers du calendrier en dehors de la période. */
    public function outsideOf(int $start, int $end): void
    {
        $ids = array_map(intval(...), $this->connection->fetchFirstColumn("SELECT id FROM {$this->tables->name('entry')} WHERE end_time < ? OR start_time > ?", [$start, $end]));
        foreach (array_chunk($ids, 1000) as $chunk) {
            $this->attachments->removeOf($chunk);
            $this->connection->executeStatement("DELETE FROM {$this->tables->name('participants')} WHERE idresa IN (?)", [$chunk], [ArrayParameterType::INTEGER]);
        }
        $tables = [
            'entry' => ['end_time', 'start_time'], 'entry_moderate' => ['end_time', 'start_time'], 'repeat' => ['end_date', 'start_time'],
            'calendar' => ['DAY', 'DAY'], 'calendrier_feries' => ['DAY', 'DAY'], 'calendrier_vacances' => ['DAY', 'DAY'],
        ];
        foreach ($tables as $table => [$lastTime, $firstTime]) {
            $this->connection->executeStatement("DELETE FROM {$this->tables->name($table)} WHERE $lastTime < ? OR $firstTime > ?", [$start, $end]);
        }
    }
}
