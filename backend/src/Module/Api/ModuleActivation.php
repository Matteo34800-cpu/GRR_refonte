<?php

declare(strict_types=1);

namespace App\Module\Api;

final readonly class ModuleActivation
{
    public function __construct(
        public bool $isActive,
    ) {
    }
}
