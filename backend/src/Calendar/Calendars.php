<?php

declare(strict_types=1);

namespace App\Calendar;

use App\Resource\Area;
use App\Shared\Database\Tables;
use Doctrine\DBAL\Connection;

/** Calendriers de l'administration. Chaque jour y est enregistré par son heure de début, minuit. */
final readonly class Calendars
{
    public function __construct(private Connection $connection, private Tables $tables)
    {
    }

    /** Aucune réservation possible : jour fermé pour tous, ou jour de la semaine masqué dans ce domaine. */
    public function isClosed(\DateTimeImmutable $day, Area $area): bool
    {
        return !\in_array((int) $day->format('w'), $area->displayedDays(), true) || $this->contains('calendar', $day);
    }

    public function isPublicHoliday(\DateTimeImmutable $day): bool
    {
        return $this->contains('calendrier_feries', $day);
    }

    public function isSchoolHoliday(\DateTimeImmutable $day): bool
    {
        return $this->contains('calendrier_vacances', $day);
    }

    /** Numéro ou nom du jour dans le cycle, s'il y en a un. */
    public function cycleDay(\DateTimeImmutable $day): ?string
    {
        $name = $this->connection->fetchOne(
            \sprintf('SELECT Jours FROM %s WHERE DAY = ?', $this->tables->name('calendrier_jours_cycle')),
            [$day->setTime(0, 0)->getTimestamp()],
        );

        return \is_string($name) && '' !== $name && '0' !== $name ? $name : null;
    }

    private function contains(string $calendar, \DateTimeImmutable $day): bool
    {
        return false !== $this->connection->fetchOne(
            \sprintf('SELECT 1 FROM %s WHERE DAY = ?', $this->tables->name($calendar)),
            [$day->setTime(0, 0)->getTimestamp()],
        );
    }
}
