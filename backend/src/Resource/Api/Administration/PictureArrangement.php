<?php

declare(strict_types=1);

namespace App\Resource\Api\Administration;

use App\Shared\Validation\ListOf;

final readonly class PictureArrangement
{
    public function __construct(
        /** La photo principale. */
        public string $main = '',
        /** @var list<string> */
        #[ListOf('string')]
        public array $removed = [],
    ) {
    }
}
