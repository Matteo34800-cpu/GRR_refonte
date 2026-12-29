<?php

declare(strict_types=1);

namespace App\Report;

use App\Booking\CustomField;

final readonly class ReportCriteria
{
    /**
     * @param \DateTimeImmutable           $end        exclue
     * @param list<ReportCondition>        $conditions
     * @param bool                         $matchesAll faux : une seule condition suffit
     * @param ReportField|CustomField|null $groupBy    lignes du résumé, null pour ne pas le calculer
     */
    public function __construct(
        public \DateTimeImmutable $start,
        public \DateTimeImmutable $end,
        public array $conditions,
        public bool $matchesAll,
        public ReportField|CustomField|null $groupBy,
    ) {
    }
}
