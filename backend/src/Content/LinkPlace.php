<?php

declare(strict_types=1);

namespace App\Content;

use App\User\UserStatus;

enum LinkPlace: int
{
    case Header = 1;
    case LoginPage = 2;

    /**
     * Statuts parmi lesquels choisir qui voit le lien. Seules des personnes non connectées voient la page de connexion.
     *
     * @return non-empty-list<string>
     */
    public function statuses(): array
    {
        return match ($this) {
            self::Header => [ContentPages::FOR_EVERYONE, ...array_map(
                static fn (UserStatus $status): string => $status->value,
                [UserStatus::Visitor, UserStatus::User, UserStatus::UserManager, UserStatus::Administrator],
            )],
            self::LoginPage => [ContentPages::FOR_EVERYONE],
        };
    }
}
