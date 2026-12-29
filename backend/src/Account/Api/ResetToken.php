<?php

declare(strict_types=1);

namespace App\Account\Api;

/** Jeton du lien reçu par mail. */
final readonly class ResetToken
{
    public function __construct(
        public string $token,
    ) {
    }
}
