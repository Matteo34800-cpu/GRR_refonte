<?php

declare(strict_types=1);

namespace App\Calendar;

use App\Settings\Settings;

/** Période ouverte aux réservations, réglée par l'administrateur. */
final readonly class BookingPeriod
{
    public function __construct(private Settings $settings)
    {
    }

    /** À minuit. */
    public function firstDay(): \DateTimeImmutable
    {
        return $this->day('begin_bookings');
    }

    /** À minuit : ce jour est encore ouvert. */
    public function lastDay(): \DateTimeImmutable
    {
        return $this->day('end_bookings');
    }

    /** @return array{firstDay: string, lastDay: string} « AAAA-MM-JJ » */
    public function toArray(): array
    {
        return ['firstDay' => $this->firstDay()->format('Y-m-d'), 'lastDay' => $this->lastDay()->format('Y-m-d')];
    }

    /**
     * Jours valides de cette liste, sans doublon et dans l'ordre. Ceux qui sortent de la période sont ignorés.
     *
     * @param list<string> $days « AAAA-MM-JJ »
     *
     * @return list<\DateTimeImmutable> à minuit
     */
    public function keepOpen(array $days, ?int $year = null): array
    {
        $kept = [];
        [$first, $last] = [$this->firstDay(), $this->lastDay()];
        foreach ($days as $text) {
            $day = \DateTimeImmutable::createFromFormat('!Y-m-d', $text, $this->settings->timezone());
            if ($day && $day->format('Y-m-d') === $text && $day >= $first && $day <= $last && (null === $year || $year === (int) $day->format('Y'))) {
                $kept[$text] = $day;
            }
        }
        ksort($kept);

        return array_values($kept);
    }

    private function day(string $setting): \DateTimeImmutable
    {
        return (new \DateTimeImmutable('@'.$this->settings->int($setting)))->setTimezone($this->settings->timezone())->setTime(0, 0);
    }
}
