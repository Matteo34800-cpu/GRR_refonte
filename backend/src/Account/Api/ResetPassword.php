<?php

declare(strict_types=1);

namespace App\Account\Api;

use App\Authentication\AcceptablePassword;

final readonly class ResetPassword
{
    public function __construct(
        #[AcceptablePassword]
        #[\SensitiveParameter]
        public string $password,
    ) {
    }
}
