<?php

declare(strict_types=1);

namespace App\Content\Api\Administration;

final readonly class TermsText
{
    public function __construct(
        public string $html = '',
        public string $title = '',
    ) {
    }
}
