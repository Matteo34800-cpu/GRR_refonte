<?php

declare(strict_types=1);

namespace App\Booking\Editing;

/** Que faire des réservations déjà posées à la place demandée ? Réservé aux administrateurs du domaine, sauf refuser. */
enum ConflictPolicy: string
{
    case Refuse = 'refuse';
    /** Supprimer celles qui gênent. */
    case Delete = 'delete';
    /** Dans une série, ne pas poser les nouvelles qui gênent. */
    case Skip = 'skip';
}
