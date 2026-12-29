<?php

declare(strict_types=1);

namespace App\Booking\Editing;

enum FormMode: string
{
    case Create = 'create';
    case Change = 'change';
    /** Nouvelle réservation remplie avec le contenu d'une autre. */
    case Copy = 'copy';
}
