<?php

declare(strict_types=1);

namespace App\Resource\Api\Administration;

/** Site du domaine, avec le module multisite. */
final readonly class SiteChoice
{
    public function __construct(
        public ?int $siteId = null,
    ) {
    }
}
