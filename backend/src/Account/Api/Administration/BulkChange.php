<?php

declare(strict_types=1);

namespace App\Account\Api\Administration;

use App\Shared\Validation\ListOf;

final readonly class BulkChange
{
    public function __construct(
        public BulkAction $action,
        /** @var list<string> */
        #[ListOf('string')]
        public array $logins = [],
    ) {
    }
}
