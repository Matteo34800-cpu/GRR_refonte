<?php

declare(strict_types=1);

namespace App\Access;

use Symfony\Component\Validator\Constraints as Assert;

/** Ce que l'administrateur choisit pour un groupe. */
final readonly class GroupDetails
{
    public function __construct(
        #[Assert\NotBlank(message: 'please_enter_name')]
        public string $name,
        public string $description = '',
        public bool $isArchived = false,
    ) {
    }
}
