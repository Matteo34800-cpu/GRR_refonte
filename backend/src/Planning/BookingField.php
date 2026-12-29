<?php

declare(strict_types=1);

namespace App\Planning;

/** Information d'une réservation dont l'administrateur choisit la place dans les plannings, selon le niveau de droits. */
enum BookingField: string
{
    case Hours = 'horaires';
    case Beneficiary = 'beneficiaire';
    case Creator = 'creator';
    case Type = 'type';
    case Title = 'short_description';
    case Description = 'full_description';
    case Participants = 'participants';
}
