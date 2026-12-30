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

    /** Rôle Symfony, qui comprend ceux des statuts inférieurs (role_hierarchy dans security.yaml). */
    public function role(): string
    {
        return match ($this) {
            self::Visitor => 'ROLE_VISITOR',
            self::User => 'ROLE_USER',
            self::UserManager => 'ROLE_USER_MANAGER',
            self::Administrator => 'ROLE_ADMIN',
        };
    }
}
