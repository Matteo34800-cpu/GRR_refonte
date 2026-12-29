<?php

declare(strict_types=1);

namespace App\Booking\Editing;

/** Bénéficiaire qui n'a pas de compte. */
final readonly class ExternalBeneficiary
{
    public function __construct(
        public string $name = '',
        public string $email = '',
    ) {
    }
}
