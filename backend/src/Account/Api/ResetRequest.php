<?php

declare(strict_types=1);

namespace App\Account\Api;

final readonly class ResetRequest
{
    public function __construct(
        public string $loginOrEmail,
        public string $captcha = '',
        public string $locale = '',
    ) {
    }
}
