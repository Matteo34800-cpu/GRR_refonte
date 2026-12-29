<?php

declare(strict_types=1);

namespace App\Access\Api\Administration;

use App\Shared\Validation\ListOf;

/** Personnes qui auront le droit sur ces lieux. */
final readonly class PeopleGrant
{
    public function __construct(
        /** @var list<int> */
        #[ListOf('int')]
        public array $places,
        /** @var list<string> identifiants */
        #[ListOf('string')]
        public array $logins = [],
    ) {
    }
}
