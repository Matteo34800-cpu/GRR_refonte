<?php

declare(strict_types=1);

namespace App\Resource;

use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;

/** Ce que l'administrateur règle sur un site. */
final readonly class SiteDetails
{
    public function __construct(
        public string $code = '',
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

    public static function fromPayload(Payload $payload): self
    {
        $details = new self(
            code: mb_strtoupper($payload->string('code')),
            name: $payload->string('name'),
            isRestricted: $payload->bool('isRestricted'),
            address1: $payload->string('address1'),
            address2: $payload->string('address2'),
            address3: $payload->string('address3'),
            postalCode: $payload->string('postalCode'),
            city: mb_strtoupper($payload->string('city')),
            country: mb_strtoupper($payload->string('country')),
            phone: $payload->string('phone'),
            fax: $payload->string('fax'),
        );
        if ('' === $details->code || '' === $details->name) {
            throw new ApiProblem(422, 'required');
        }

        return $details;
    }
}
