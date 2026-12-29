<?php

declare(strict_types=1);

namespace App\Contact;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class ContactMessage
{
    public function __construct(
        #[Assert\NotBlank(message: 'champ_obligatoire')]
        #[Assert\Email(message: 'champ_obligatoire')]
        public string $replyTo,
        #[Assert\NotBlank(message: 'champ_obligatoire')]
        public string $subject,
        #[Assert\NotBlank(message: 'champ_obligatoire')]
        public string $message,
        /** Identifiant d'un compte, ou nom d'un des contacts du site. */
        public string $target = '',
        public bool $isAccount = false,
    ) {
    }
}
