<?php

declare(strict_types=1);

namespace App\ExternalLogin\Api;

final readonly class PurgeRequest
{
    public function __construct(
        public PurgeAction $action,
    ) {
    }
}
