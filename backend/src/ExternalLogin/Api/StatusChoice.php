<?php

declare(strict_types=1);

namespace App\ExternalLogin\Api;

use App\User\UserStatus;

final readonly class StatusChoice
{
    public function __construct(
        public UserStatus $status,
    ) {
    }
}
