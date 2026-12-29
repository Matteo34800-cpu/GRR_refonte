<?php

declare(strict_types=1);

namespace App\BookingRequest;

/** Coordonnées que la personne a saisies dans le formulaire. */
final readonly class Requester
{
    public function __construct(public string $lastName, public string $firstName, public string $email, public string $phone)
    {
    }

    public function fullName(): string
    {
        return trim("$this->firstName $this->lastName");
    }
}
