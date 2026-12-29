<?php

declare(strict_types=1);

namespace App\Access\Api\Administration;

use App\Shared\Validation\ListOf;

/** Groupes qui auront le droit sur ces lieux. */
final readonly class GroupsGrant
{
    public function __construct(
        /** @var list<int> */
        #[ListOf('int')]
        public array $places,
        /** @var list<int> */
        #[ListOf('int')]
        public array $groups = [],
    ) {
    }
}
