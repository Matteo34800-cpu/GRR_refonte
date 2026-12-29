<?php

declare(strict_types=1);

namespace App\Calendar;

use App\Administration\AdminPage;
use App\Administration\OpensAdminPage;

/** Calendriers où chaque jour est coché ou non. La valeur sert dans les adresses de l'API. */
enum DayCalendar: string implements OpensAdminPage
{
    /** Aucune réservation possible. */
    case Closed = 'closed';
    case PublicHolidays = 'public-holidays';
    case SchoolHolidays = 'school-holidays';

    public function page(): AdminPage
    {
        return match ($this) {
            self::Closed => AdminPage::ClosedDays,
            self::PublicHolidays => AdminPage::PublicHolidays,
            self::SchoolHolidays => AdminPage::SchoolHolidays,
        };
    }

    public function table(): string
    {
        return match ($this) {
            self::Closed => 'calendar',
            self::PublicHolidays => 'calendrier_feries',
            self::SchoolHolidays => 'calendrier_vacances',
        };
    }
}
