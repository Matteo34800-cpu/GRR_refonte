<?php

declare(strict_types=1);

namespace App\Resource;

/** Remplissage de la « brève description » d'une réservation, choisi pour chaque domaine. */
enum TitlePolicy: int
{
    case Optional = 0;
    case Required = 1;
    /** Obligatoire, et proposée d'office avec le nom du bénéficiaire. */
    case BeneficiaryName = 2;

    public function key(): string
    {
        return lcfirst($this->name);
    }
}
