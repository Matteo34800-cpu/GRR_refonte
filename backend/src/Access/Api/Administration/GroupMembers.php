<?php

declare(strict_types=1);

namespace App\Access\Api\Administration;

use App\Shared\Validation\ListOf;

final readonly class GroupMembers
{
    public function __construct(
        /** @var list<string> identifiants */
        #[ListOf('string')]
        public array $members = [],
    ) {
    }
}
