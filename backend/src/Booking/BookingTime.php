<?php

declare(strict_types=1);

namespace App\Booking;

use App\Resource\Area;
use App\Resource\PeriodNames;
use App\Settings\Settings;

/** Écrit les dates et durées d'une réservation, en heures ou en créneaux intitulés selon le domaine. */
final readonly class BookingTime
{
    private const DAY = 86400;
    private const UNITS = ['weeks' => 604800, 'days' => self::DAY, 'hours' => 3600, 'minutes' => 60];

    public function __construct(private PeriodNames $periodNames, private Settings $settings)
    {
    }

    /** @return array{date: string, time: string} */
    public function start(int $timestamp, Area $area): array
    {
        return $this->moment($timestamp, $area, 0);
    }

    /**
     * Avec des créneaux intitulés, la fin est le nom du dernier créneau occupé.
     *
     * @return array{date: string, time: string}
     */
    public function end(int $timestamp, Area $area): array
    {
        return $this->moment($timestamp, $area, -1);
    }

    /** @return list<array{unit: string, count: int}> de la plus grande unité à la plus petite */
    public function duration(int $start, int $end, Area $area): array
    {
        $seconds = $end - $start;
        if ($area->usesPeriods()) {
            [$first, $last] = [$this->local($start), $this->local($end)];
            $days = (int) $first->setTime(0, 0)->diff($last->setTime(0, 0))->days;
            // Un créneau intitulé est enregistré comme une minute
            $periods = (int) $last->format('i') - (int) $first->format('i');

            return 0 === $periods
                ? [['unit' => 'days', 'count' => $days]]
                : [['unit' => 'periods', 'count' => $days * \count($this->periodNames->of($area)) + $periods]];
        }
        $duration = [];
        foreach (self::UNITS as $unit => $length) {
            if ($seconds >= $length) {
                $duration[] = ['unit' => $unit, 'count' => intdiv($seconds, $length)];
                $seconds %= $length;
            }
        }

        return $duration;
    }

    /**
     * Heure réelle, même quand le domaine utilise des créneaux intitulés.
     *
     * @return array{date: string, time: string}
     */
    public function clock(int $timestamp, Area $area): array
    {
        $moment = $this->local($timestamp);

        return ['date' => $moment->format('Y-m-d'), 'time' => $moment->format($area->usesTwentyFourHourFormat() ? 'H:i' : 'h:ia')];
    }

    public function day(int $timestamp): string
    {
        return $this->local($timestamp)->format('Y-m-d');
    }

    public function local(int $timestamp): \DateTimeImmutable
    {
        return (new \DateTimeImmutable('@'.$timestamp))->setTimezone($this->settings->timezone());
    }

    /** @return array{date: string, time: string} */
    private function moment(int $timestamp, Area $area, int $shift): array
    {
        if (!$area->usesPeriods()) {
            return $this->clock($timestamp, $area);
        }
        $moment = $this->local($timestamp);
        $names = $this->periodNames->of($area);
        $period = (int) $moment->format('i') + $shift;
        if ($period < 0) {
            // Une fin à minuit désigne le dernier créneau de la veille
            $moment = $moment->modify('-1 day');
            $period = \count($names) - 1;
        }

        return ['date' => $moment->format('Y-m-d'), 'time' => $names[min($period, \count($names) - 1)] ?? ''];
    }
}
