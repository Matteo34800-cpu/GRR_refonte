<?php

declare(strict_types=1);

namespace App\Shared\Validation;

use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Constraints\Compound;

/** Liste dont chaque élément est du type donné : Symfony ne vérifie que le type de la liste elle-même. */
#[\Attribute(\Attribute::TARGET_PROPERTY)]
final class ListOf extends Compound
{
    public function __construct(private readonly string $type)
    {
        parent::__construct();
    }

    protected function getConstraints(array $options): array
    {
        return [new Assert\All([new Assert\NotNull(message: 'invalid_parameters'), new Assert\Type($this->type, message: 'invalid_parameters')])];
    }
}
