<?php

declare(strict_types=1);

namespace App\User;

use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;

/** Ce qu'un gestionnaire d'utilisateurs choisit pour un compte, en plus de l'identifiant et du mot de passe. */
final readonly class UserDetails
{
    public function __construct(
        public string $lastName = '',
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
        public Preferences $preferences = new Preferences(),
    ) {
    }

    public static function fromPayload(Payload $payload): self
    {
        if ('' === $payload->string('lastName') || '' === $payload->string('firstName')) {
            throw new ApiProblem(422, 'please_enter_name');
        }

        return new self(
            lastName: $payload->string('lastName'),
            firstName: $payload->string('firstName'),
            email: $payload->string('email'),
            mobilePhone: $payload->string('mobilePhone'),
            landlinePhone: $payload->string('landlinePhone'),
            status: UserStatus::tryFrom($payload->string('status')) ?? throw self::invalid(),
            isActive: $payload->bool('isActive'),
            isLocal: $payload->bool('isLocal'),
            mustChangePassword: $payload->bool('mustChangePassword'),
            refusesMails: $payload->bool('refusesMails'),
            comment: $payload->string('comment'),
            preferences: Preferences::fromPayload($payload->child('preferences') ?? throw self::invalid()),
        );
    }

    private static function invalid(): ApiProblem
    {
        return new ApiProblem(400, 'invalid_parameters');
    }
}
