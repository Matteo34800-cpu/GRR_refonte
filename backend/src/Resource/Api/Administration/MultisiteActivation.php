<?php

declare(strict_types=1);

namespace App\Resource\Api\Administration;

final readonly class MultisiteActivation
{
    public function __construct(
        public bool $isEnabled,
    ) {
    }
}
