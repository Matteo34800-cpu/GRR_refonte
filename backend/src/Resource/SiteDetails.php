<?php

declare(strict_types=1);

namespace App\Resource;

use Symfony\Component\Validator\Constraints as Assert;

/** Ce que l'administrateur règle sur un site. */
final readonly class SiteDetails
{
    public function __construct(
        #[Assert\NotBlank(message: 'required')]
        public string $code = '',
        #[Assert\NotBlank(message: 'required')]
        public string $name = '',
        public bool $isRestricted = false,
        public string $address1 = '',
        public string $address2 = '',
        public string $address3 = '',
        public string $postalCode = '',
        public string $city = '',
        public string $country = '',
        public string $phone = '',
        public string $fax = '',
    ) {
    }
}
