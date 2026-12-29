<?php

declare(strict_types=1);

namespace App\User;

/** Statut général d'un compte, tel qu'enregistré dans la colonne « statut ». */
enum UserStatus: string
{
    case Visitor = 'visiteur';
    case User = 'utilisateur';
    case UserManager = 'gestionnaire_utilisateur';
    case Administrator = 'administrateur';

    /** @return list<string> */
    public function roles(): array
    {
        return match ($this) {
            self::Visitor => ['ROLE_VISITOR'],
            self::User => ['ROLE_USER'],
            self::UserManager => ['ROLE_USER', 'ROLE_USER_MANAGER'],
            self::Administrator => ['ROLE_USER', 'ROLE_USER_MANAGER', 'ROLE_ADMIN'],
        };
    }
}
