<?php

declare(strict_types=1);

namespace App\User;

use Symfony\Component\Validator\Constraints as Assert;

/** Ce qu'un gestionnaire d'utilisateurs choisit pour un compte, en plus de l'identifiant et du mot de passe. */
final readonly class UserDetails
{
    public function __construct(
        #[Assert\NotBlank(message: 'please_enter_name')]
        public string $lastName = '',
        #[Assert\NotBlank(message: 'please_enter_name')]
        public string $firstName = '',
        public string $email = '',
        public string $mobilePhone = '',
        public string $landlinePhone = '',
        public UserStatus $status = UserStatus::Visitor,
        public bool $isActive = true,
        public bool $isLocal = true,
        public bool $mustChangePassword = false,
        public bool $refusesMails = false,
        public string $comment = '',
        #[Assert\Valid]
        public Preferences $preferences = new Preferences(),
    ) {
    }
}
