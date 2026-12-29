<?php

declare(strict_types=1);

namespace App\Authentication\TwoFactor;

/** Code reçu par mail. */
final readonly class ReceivedCode
{
    public function __construct(
        public string $code = '',
        /** Ne plus demander de code sur cet appareil. */
        public bool $trustDevice = false,
    ) {
    }
}
