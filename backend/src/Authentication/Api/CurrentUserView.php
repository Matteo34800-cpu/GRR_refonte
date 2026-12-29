<?php

declare(strict_types=1);

namespace App\Authentication\Api;

use App\User\User;

/** Ce que l'interface a besoin de savoir sur l'utilisateur connecté. */
final readonly class CurrentUserView
{
    /** @return array<string, mixed> */
    public function of(User $user): array
    {
        return [
            'login' => $user->getUserIdentifier(),
            'firstName' => $user->firstName(),
            'lastName' => $user->lastName(),
            'status' => $user->status()->value,
            'mustChangePassword' => $user->mustChangePassword(),
            'theme' => $user->theme() ?: null,
            'locale' => $user->locale() ?: null,
        ];
    }
}
