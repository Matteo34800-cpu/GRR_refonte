<?php

declare(strict_types=1);

namespace App\Content\Api\Administration;

use App\Content\LinkPlace;

final readonly class NewLinkPlace
{
    public function __construct(
        public LinkPlace $place,
    ) {
    }
}
