<?php

declare(strict_types=1);

namespace App\ExternalLogin;

/** Une personne telle que la décrit le service qui l'a reconnue. Ce qu'il ne dit pas est vide. */
final readonly class ExternalPerson
{
    public function __construct(
        public string $login,
        public string $lastName = '',
        public string $firstName = '',
        public string $email = '',
        public string $locale = '',
        /** Fonction dans l'établissement, qui peut décider du statut. */
        public string $jobCode = '',
        public string $jobLabel = '',
    ) {
    }

    /** Les informations de l'autre, complétées par celles-ci. */
    public function completing(self $other): self
    {
        return new self(
            $this->login,
            $other->lastName ?: $this->lastName,
            $other->firstName ?: $this->firstName,
            $other->email ?: $this->email,
            $this->locale,
            $this->jobCode,
            $this->jobLabel,
        );
    }
}
