<?php

declare(strict_types=1);

namespace App\Mail\Api\Administration;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class TestAddress
{
    public function __construct(
        #[Assert\NotBlank(message: 'invalid_parameters')]
        #[Assert\Email(message: 'invalid_parameters')]
        public string $address,
    ) {
    }
}
