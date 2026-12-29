<?php

declare(strict_types=1);

namespace App\Resource;

/** Remplissage de la « description complète » d'une réservation, choisi pour chaque domaine. */
enum DescriptionPolicy: int
{
    case Optional = 0;
    case Required = 1;
    case Hidden = 2;

    public function key(): string
    {
        return lcfirst($this->name);
    }
}
