<?php

declare(strict_types=1);

namespace App\Calendar;

use App\Resource\Area;
use App\Settings\Settings;
use App\Shared\Database\Tables;
use Doctrine\DBAL\Connection;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Calendriers de l'administration. Chaque jour y est enregistré par son heure de début, minuit.
 * Un calendrier est lu en une fois : les plannings sur plusieurs mois demandent des centaines de jours.
 */
final class Calendars implements ResetInterface
{
    private const CYCLE = 'calendrier_jours_cycle';

    /** @var array<string, array<int, string>> valeur de chaque jour enregistré, par calendrier */
    private array $loaded = [];

    public function __construct(private readonly Connection $connection, private readonly Tables $tables, private readonly Settings $settings)
    {
    }

    /** Aucune réservation possible : jour fermé pour tous, ou jour de la semaine masqué dans ce domaine. */
    public function isClosed(\DateTimeImmutable $day, Area $area): bool
    {
        return !\in_array((int) $day->format('w'), $area->displayedDays(), true) || $this->contains(DayCalendar::Closed, $day);
    }

    public function isPublicHoliday(\DateTimeImmutable $day): bool
    {
        return $this->contains(DayCalendar::PublicHolidays, $day);
    }

    public function isSchoolHoliday(\DateTimeImmutable $day): bool
    {
        return $this->contains(DayCalendar::SchoolHolidays, $day);
    }

    /** Numéro ou nom du jour dans le cycle, s'il y en a un. */
    public function cycleDay(\DateTimeImmutable $day): ?string
    {
        $name = $this->days(self::CYCLE, 'Jours')[self::key($day)] ?? '';

        return '' !== $name && '0' !== $name ? $name : null;
    }

    /** @return list<string> « AAAA-MM-JJ », dans l'ordre */
    public function daysOf(DayCalendar $calendar): array
    {
        $days = array_map($this->date(...), array_keys($this->days($calendar->table())));
        sort($days);

        return $days;
    }

    /**
     * Remplace les jours d'un calendrier entre deux dates.
     *
     * @param list<\DateTimeImmutable> $days compris entre ces dates
     */
    public function replace(DayCalendar $calendar, \DateTimeImmutable $first, \DateTimeImmutable $last, array $days): void
    {
        $table = $this->tables->name($calendar->table());
        $this->connection->transactional(function () use ($table, $first, $last, $days): void {
            $this->connection->executeStatement("DELETE FROM $table WHERE DAY BETWEEN ? AND ?", [self::key($first), self::key($last)]);
            foreach ($days as $day) {
                $this->connection->insert($table, ['DAY' => self::key($day)]);
            }
        });
        $this->reset();
    }

    /** @return array<string, string> numéro ou nom de chaque jour du cycle, par date « AAAA-MM-JJ » */
    public function cycleDays(): array
    {
        $names = [];
        foreach ($this->days(self::CYCLE, 'Jours') as $time => $name) {
            $names[$this->date($time)] = (string) $name;
        }

        return $names;
    }

    /**
     * Recrée tout le cycle : ces jours sont numérotés l'un après l'autre.
     *
     * @param list<\DateTimeImmutable> $days   dans l'ordre
     * @param int                      $length nombre de jours du cycle
     * @param int                      $number numéro du premier jour
     */
    public function numberCycle(array $days, int $length, int $number): void
    {
        $table = $this->tables->name(self::CYCLE);
        $this->connection->transactional(function () use ($table, $days, $length, $number): void {
            $this->connection->executeStatement("DELETE FROM $table");
            foreach ($days as $day) {
                $this->connection->insert($table, ['DAY' => self::key($day), 'Jours' => (string) $number]);
                $number = $number % $length + 1;
            }
        });
        $this->reset();
    }

    /** @param ?string $name numéro ou nom, null pour retirer ce jour du cycle */
    public function nameCycleDay(\DateTimeImmutable $day, ?string $name): void
    {
        $table = $this->tables->name(self::CYCLE);
        $this->connection->delete($table, ['DAY' => self::key($day)]);
        if (null !== $name) {
            $this->connection->insert($table, ['DAY' => self::key($day), 'Jours' => $name]);
        }
        $this->reset();
    }

    public function reset(): void
    {
        $this->loaded = [];
    }

    private function contains(DayCalendar $calendar, \DateTimeImmutable $day): bool
    {
        return isset($this->days($calendar->table())[self::key($day)]);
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

    private function date(int $time): string
    {
        return (new \DateTimeImmutable("@$time"))->setTimezone($this->settings->timezone())->format('Y-m-d');
    }

    private static function key(\DateTimeImmutable $day): int
    {
        return $day->setTime(0, 0)->getTimestamp();
    }
}
