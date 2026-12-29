<?php

declare(strict_types=1);

namespace App\Report\Api;

use Symfony\Component\Validator\Constraints as Assert;

/** Critères du rapport. */
final readonly class ReportForm
{
    public function __construct(
        #[Assert\NotNull(message: 'invalid_parameters')]
        public ?\DateTimeImmutable $start,
        #[Assert\NotNull(message: 'invalid_parameters')]
        public ?\DateTimeImmutable $end,
        /** @var list<ConditionForm> */
        public array $conditions = [],
        /** Toutes les conditions, ou une seule. */
        public bool $matchesAll = true,
        public ?string $groupBy = null,
        public bool $listsEntries = true,
    ) {
    }
}
