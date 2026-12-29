<?php

declare(strict_types=1);

namespace App\Planning;

use App\Resource\Area;
use App\Shared\Database\Tables;
use App\Shared\Text\StoredText;
use Doctrine\DBAL\Connection;

/**
 * Créneaux d'une journée dans un domaine.
 *
 * Les créneaux intitulés sont enregistrés comme des minutes à partir de midi : le premier à 12:00, le deuxième à 12:01…
 */
final readonly class DaySchedule
{
    private const PERIODS_HOUR = 12;
    private const PERIOD_SECONDS = 60;

    /** @param list<Slot> $slots */
    private function __construct(public array $slots, public int $start, public int $slotSeconds)
    {
    }

    public static function of(Area $area, \DateTimeImmutable $day, Connection $connection, Tables $tables): self
    {
        if ($area->usesPeriods()) {
            /** @var list<string> $names */
            $names = $connection->fetchFirstColumn(
                \sprintf('SELECT nom_periode FROM %s WHERE id_area = ? ORDER BY num_periode', $tables->name('area_periodes')),
                [$area->id()],
            );

            return self::periods($day, $names);
        }

        return self::hours($area, $day);
    }

    public function end(): int
    {
        return $this->start + \count($this->slots) * $this->slotSeconds;
    }

    /** @param list<string> $names */
    private static function periods(\DateTimeImmutable $day, array $names): self
    {
        $start = $day->setTime(self::PERIODS_HOUR, 0)->getTimestamp();
        $slots = [];
        foreach ($names as $number => $name) {
            $slots[] = new Slot($start + $number * self::PERIOD_SECONDS, self::PERIODS_HOUR, $number, StoredText::decode($name), $number);
        }

        return new self($slots, $start, self::PERIOD_SECONDS);
    }

    private static function hours(Area $area, \DateTimeImmutable $day): self
    {
        $format = $area->usesTwentyFourHourFormat() ? 'H:i' : 'h:ia';
        $opening = $day->setTime($area->openingHour(), 0);
        $closing = $day->setTime($area->closingHour(), $area->closingMinutes())->getTimestamp();
        $seconds = max(60, $area->slotSeconds());
        $slots = [];
        for ($start = $opening->getTimestamp(); $start < $closing; $start += $seconds) {
            $time = $opening->setTimestamp($start);
            $slots[] = new Slot(
                $start,
                (int) $time->format('H'),
                (int) $time->format('i'),
                $time->format($format).' - '.$time->setTimestamp($start + $seconds)->format($format),
            );
        }

        return new self($slots, $opening->getTimestamp(), $seconds);
    }
}
