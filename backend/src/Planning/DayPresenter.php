<?php

declare(strict_types=1);

namespace App\Planning;

use App\Calendar\Calendars;
use App\Resource\Area;
use App\Settings\Settings;

/** Ce que les plannings disent d'un jour : férié, vacances, jour du cycle, fermé. */
final readonly class DayPresenter
{
    public function __construct(private Calendars $calendars, private Settings $settings)
    {
    }

    /** @return array{date: string, dayType: ?string, cycleDay: ?string, isClosed: bool} */
    public function present(\DateTimeImmutable $day, Area $area): array
    {
        return [
            'date' => $day->format('Y-m-d'),
            'dayType' => match (true) {
                $this->settings->bool('show_feries') && $this->calendars->isPublicHoliday($day) => 'publicHoliday',
                $this->settings->bool('show_holidays') && $this->calendars->isSchoolHoliday($day) => 'schoolHoliday',
                default => null,
            },
            'cycleDay' => $this->settings->bool('jours_cycles_actif') ? $this->calendars->cycleDay($day) : null,
            'isClosed' => $this->calendars->isClosed($day, $area),
        ];
    }
}
