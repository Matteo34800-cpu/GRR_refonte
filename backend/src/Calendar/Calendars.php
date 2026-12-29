<?php

declare(strict_types=1);

namespace App\Calendar;

use App\Resource\Area;
use App\Shared\Database\Tables;
use Doctrine\DBAL\Connection;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Calendriers de l'administration. Chaque jour y est enregistré par son heure de début, minuit.
 * Un calendrier est lu en une fois : les plannings sur plusieurs mois demandent des centaines de jours.
 */
final class Calendars implements ResetInterface
{
    /** @var array<string, array<int, string>> valeur de chaque jour enregistré, par calendrier */
    private array $loaded = [];

    public function __construct(private readonly Connection $connection, private readonly Tables $tables)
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
        $name = $this->days('calendrier_jours_cycle', 'Jours')[self::key($day)] ?? '';

        return '' !== $name && '0' !== $name ? $name : null;
    }

    public function reset(): void
    {
        $this->loaded = [];
    }

    private function contains(string $calendar, \DateTimeImmutable $day): bool
    {
        return isset($this->days($calendar)[self::key($day)]);
    }

    /** @return array<int, string> */
    private function days(string $calendar, string $value = "''"): array
    {
        /** @var array<int, string> $days */
        $days = $this->loaded[$calendar] ??= $this->connection->fetchAllKeyValue(
            \sprintf('SELECT DAY, %s FROM %s', $value, $this->tables->name($calendar)),
        );

        return $days;
    }

    private static function key(\DateTimeImmutable $day): int
    {
        return $day->setTime(0, 0)->getTimestamp();
    }
}
