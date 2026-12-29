<?php

declare(strict_types=1);

namespace App\Booking;

use App\Shared\Database\Tables;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;

/** Efface d'un coup beaucoup de réservations, sans prévenir personne : leur ressource disparaît, ses horaires n'ont plus le même sens, elles sortent de la période ouverte, ou un administrateur le demande. */
final readonly class BookingPurge
{
    private const CHUNK = 1000;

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
        foreach (array_chunk($ids, self::CHUNK) as $chunk) {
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

    /**
     * Réservations qui seraient effacées par « between », y compris celles déjà supprimées, gardées pour l'historique.
     *
     * @param list<int> $areaIds
     *
     * @return array<int, int> par domaine
     */
    public function countBetween(array $areaIds, ?int $start, ?int $end): array
    {
        [$selection, $values, $types] = $this->selection($areaIds, $start, $end);

        return array_map(intval(...), $this->connection->fetchAllKeyValue("SELECT room.area_id, COUNT(*) $selection GROUP BY room.area_id", $values, $types));
    }

    /**
     * Efface les réservations entièrement comprises dans la période, et les séries qui n'en ont plus.
     *
     * @param list<int> $areaIds
     *
     * @return int nombre de réservations effacées
     */
    public function between(array $areaIds, ?int $start, ?int $end): int
    {
        [$selection, $values, $types] = $this->selection($areaIds, $start, $end);
        $bookings = $this->connection->fetchAllKeyValue("SELECT entry.id, entry.repeat_id $selection", $values, $types);
        $series = array_values(array_unique(array_filter(array_map(intval(...), $bookings))));
        foreach (array_chunk(array_keys($bookings), self::CHUNK) as $ids) {
            $this->attachments->removeOf($ids);
            foreach (['participants' => 'idresa', 'entry_moderate' => 'id', 'entry' => 'id'] as $table => $column) {
                $this->connection->executeStatement("DELETE FROM {$this->tables->name($table)} WHERE $column IN (?)", [$ids], [ArrayParameterType::INTEGER]);
            }
        }
        foreach (array_chunk($series, self::CHUNK) as $ids) {
            $this->connection->executeStatement(
                "DELETE FROM {$this->tables->name('repeat')} WHERE id IN (?) AND id NOT IN (SELECT repeat_id FROM {$this->tables->name('entry')} WHERE repeat_id IN (?))",
                [$ids, $ids],
                [ArrayParameterType::INTEGER, ArrayParameterType::INTEGER],
            );
        }

        return \count($bookings);
    }

    /**
     * @param list<int> $areaIds
     *
     * @return array{string, list<list<int>|int>, list<ArrayParameterType|ParameterType>}
     */
    private function selection(array $areaIds, ?int $start, ?int $end): array
    {
        $sql = "FROM {$this->tables->name('entry')} entry JOIN {$this->tables->name('room')} room ON room.id = entry.room_id WHERE room.area_id IN (?)";
        [$values, $types] = [[$areaIds], [ArrayParameterType::INTEGER]];
        foreach (['entry.start_time >= ?' => $start, 'entry.end_time < ?' => $end] as $condition => $time) {
            if (null !== $time) {
                $sql .= " AND $condition";
                $values[] = $time;
                $types[] = ParameterType::INTEGER;
            }
        }

        return [$sql, $values, $types];
    }
}
