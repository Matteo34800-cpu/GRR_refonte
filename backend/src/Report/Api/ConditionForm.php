<?php

declare(strict_types=1);

namespace App\Report\Api;

final readonly class ConditionForm
{
    public function __construct(
        public string $field,
        public bool $contains = true,
        public string $text = '',
    ) {
    }
}
