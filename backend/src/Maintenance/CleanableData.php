<?php

declare(strict_types=1);

namespace App\Maintenance;

/** Ce que l'administrateur peut effacer d'un coup. La valeur sert dans l'API. */
enum CleanableData: string
{
    case ConnectionLog = 'connection-log';
    case MailLog = 'mail-log';
    case BookingLog = 'booking-log';
    case Bookings = 'bookings';
    case DeletedBookings = 'deleted-bookings';
    case SchoolHolidays = 'school-holidays';
    case PublicHolidays = 'public-holidays';
    case ClosedDays = 'closed-days';

    /** S'efface aussi jusqu'à une date seulement. */
    public function isDated(): bool
    {
        return \in_array($this, [self::ConnectionLog, self::MailLog, self::BookingLog, self::Bookings], true);
    }
}
