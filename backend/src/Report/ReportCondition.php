<?php

declare(strict_types=1);

namespace App\Report;

use App\Booking\CustomField;

final readonly class ReportCondition
{
    /** @param bool $contains faux : le texte ne doit pas y figurer */
    public function __construct(public ReportField|CustomField $field, public bool $contains, public string $text)
    {
    }
}
