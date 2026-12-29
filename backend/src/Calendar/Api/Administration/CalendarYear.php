<?php

declare(strict_types=1);

namespace App\Calendar\Api\Administration;

use App\Shared\Validation\ListOf;

/** Jours cochés d'une année. */
final readonly class CalendarYear
{
    public function __construct(
        public int $year,
        /** @var list<string> « AAAA-MM-JJ » */
        #[ListOf('string')]
        public array $days = [],
    ) {
    }
}
