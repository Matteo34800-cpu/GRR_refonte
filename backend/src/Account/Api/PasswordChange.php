<?php

declare(strict_types=1);

namespace App\Account\Api;

final readonly class PasswordChange
{
    public function __construct(
        #[\SensitiveParameter]
        public string $current,
        #[\SensitiveParameter]
        public string $new,
    ) {
    }
}
