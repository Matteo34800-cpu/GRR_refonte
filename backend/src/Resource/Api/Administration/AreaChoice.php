<?php

declare(strict_types=1);

namespace App\Resource\Api\Administration;

/** Domaine où mettre la ressource. */
final readonly class AreaChoice
{
    public function __construct(
        public ?int $areaId = null,
    ) {
    }
}
