<?php

declare(strict_types=1);

namespace App\Maintenance;

use App\Booking\BookingPurge;
use App\Shared\Database\Tables;
use Doctrine\DBAL\Connection;

/** Efface définitivement des données devenues inutiles. */
final readonly class Cleaning
{
    /** Table à vider pour chaque sorte de données. */
    private const TABLES = [
        CleanableData::ConnectionLog->value => 'log',
        CleanableData::MailLog->value => 'log_mail',
        CleanableData::BookingLog->value => 'log_resa',
        CleanableData::Bookings->value => 'log_resa',
        CleanableData::SchoolHolidays->value => 'calendrier_vacances',
        CleanableData::PublicHolidays->value => 'calendrier_feries',
        CleanableData::ClosedDays->value => 'calendar',
    ];

    public function __construct(private Connection $connection, private Tables $tables, private BookingPurge $bookings)
    {
    }

    /** Efface ce qui est antérieur à ce jour. */
    public function before(CleanableData $data, \DateTimeImmutable $day): void
    {
        $time = $day->getTimestamp();
        switch ($data) {
            case CleanableData::ConnectionLog:
                $this->delete('log', 'START < ?', $day->format('Y-m-d'));
                break;
            case CleanableData::MailLog:
                $this->delete('log_mail', 'date < ?', $time);
                break;
            case CleanableData::Bookings:
                $this->bookings->endedBefore($time);
                // no break
            case CleanableData::BookingLog:
                $this->delete('log_resa', 'date < ?', $time);
                break;
            default:
                throw new \LogicException("{$data->name} ne s'efface pas jusqu'à une date.");
        }
    }

    public function all(CleanableData $data): void
    {
        switch ($data) {
            case CleanableData::DeletedBookings:
                $this->bookings->deleted();
                break;
            case CleanableData::Bookings:
                $this->bookings->all();
                // no break
            default:
                $this->delete(self::TABLES[$data->value]);
        }
    }

    private function delete(string $table, string $condition = '1 = 1', string|int ...$params): void
    {
        $this->connection->executeStatement("DELETE FROM {$this->tables->name($table)} WHERE $condition", array_values($params));
    }
}
