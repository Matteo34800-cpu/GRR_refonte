<?php

declare(strict_types=1);

namespace App\Account\Api;

use App\User\Preferences;
use Symfony\Component\Validator\Constraints as Assert;

/** Ce qu'une personne change de son compte. Ce qu'elle n'a pas le droit de changer est ignoré. */
final readonly class Profile
{
    public function __construct(
        public string $lastName = '',
        public string $firstName = '',
        public string $email = '',
        public string $mobilePhone = '',
        public string $landlinePhone = '',
        #[Assert\Valid]
        public ?Preferences $preferences = null,
        /** Null pour le garder. */
        #[\SensitiveParameter]
        public ?PasswordChange $password = null,
    ) {
    }
}
