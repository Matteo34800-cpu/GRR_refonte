<?php

declare(strict_types=1);

namespace App\Installation\Api;

use App\Installation\ConnectionSettings;
use App\Installation\NewSite;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class InstallationRequest
{
    public function __construct(
        #[Assert\Valid]
        public ConnectionSettings $connection,
        #[Assert\Valid]
        public NewSite $site,
    ) {
    }
}
