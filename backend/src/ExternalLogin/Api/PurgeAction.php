<?php

declare(strict_types=1);

namespace App\ExternalLogin\Api;

/** Ce que l'administrateur peut effacer. La valeur sert dans l'API. */
enum PurgeAction: string
{
    /** Les droits dont le compte n'existe plus. */
    case Links = 'links';
    /** Les comptes qui n'ont aucun droit. */
    case Unprivileged = 'unprivileged';
    case Accounts = 'accounts';
    /** Les comptes et leurs réservations. */
    case AccountsAndBookings = 'bookings';
}
