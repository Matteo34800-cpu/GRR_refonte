<?php

declare(strict_types=1);

namespace App\Booking\Api\Administration;

use App\Shared\Validation\ListOf;

/** Types de réservation proposés dans un domaine. */
final readonly class OfferedTypes
{
    public function __construct(
        /** @var list<int> */
        #[ListOf('int')]
        public array $used = [],
        /** Type proposé d'office. */
        public ?int $default = null,
    ) {
    }
}
