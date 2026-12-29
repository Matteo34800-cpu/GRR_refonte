<?php

declare(strict_types=1);

namespace App\Booking\Api\Administration;

final readonly class CustomFieldArea
{
    public function __construct(
        public int $areaId,
    ) {
    }
}
