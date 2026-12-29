<?php

declare(strict_types=1);

namespace App\Calendar\Api\Administration;

use Symfony\Component\Validator\Constraints as Assert;

/** Numéro du cycle, titre, ou null pour retirer le jour du cycle. */
final readonly class CycleDayName
{
    public function __construct(
        /** La colonne compte 20 caractères. */
        #[Assert\NotBlank(message: 'admin_calend_jour_cycle_titre_invalide', allowNull: true)]
        #[Assert\Regex('/^(\d+|\p{L}[\p{L}\p{N} _.\-]{0,19})$/u', message: 'admin_calend_jour_cycle_titre_invalide')]
        public ?string $name = null,
    ) {
    }
}
