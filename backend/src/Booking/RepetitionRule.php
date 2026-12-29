<?php

declare(strict_types=1);

namespace App\Booking;

enum RepetitionRule: int
{
    case Daily = 1;
    case Weekly = 2;
    /** Le même jour du mois. */
    case MonthlyByDate = 3;
    case Yearly = 4;
    /** Le même jour de la semaine dans le mois : le deuxième mardi… */
    case MonthlyByWeekday = 5;
    /** Le même jour du cycle « Jours Cycles ». */
    case CycleDay = 6;
    /** Un rang et un jour choisis : le premier lundi, le dernier vendredi… */
    case MonthlyByRank = 7;
}
