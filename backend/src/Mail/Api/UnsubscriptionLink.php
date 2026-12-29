<?php

declare(strict_types=1);

namespace App\Mail\Api;

final readonly class UnsubscriptionLink
{
    public function __construct(
        public string $token = '',
    ) {
    }
}
