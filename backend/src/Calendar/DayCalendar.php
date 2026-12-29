<?php

declare(strict_types=1);

namespace App\Calendar;

/** Calendriers où chaque jour est coché ou non. La valeur sert dans les adresses de l'API. */
enum DayCalendar: string
{
    /** Aucune réservation possible. */
    case Closed = 'closed';
    case PublicHolidays = 'public-holidays';
    case SchoolHolidays = 'school-holidays';

    public function table(): string
    {
        return match ($this) {
            self::Closed => 'calendar',
            self::PublicHolidays => 'calendrier_feries',
            self::SchoolHolidays => 'calendrier_vacances',
        };
    }
}
