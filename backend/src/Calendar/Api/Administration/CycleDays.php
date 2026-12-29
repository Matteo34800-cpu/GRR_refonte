<?php

declare(strict_types=1);

namespace App\Calendar\Api\Administration;

use App\Shared\Validation\ListOf;

/** Jours cochés pour recréer le cycle. */
final readonly class CycleDays
{
    public function __construct(
        /** @var list<string> « AAAA-MM-JJ » */
        #[ListOf('string')]
        public array $days = [],
    ) {
    }
}
