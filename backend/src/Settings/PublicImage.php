<?php

declare(strict_types=1);

namespace App\Settings;

use App\Administration\AdminPage;
use App\Administration\OpensAdminPage;

/** Images choisies par l'administrateur et visibles avant la connexion. */
enum PublicImage: string implements OpensAdminPage
{
    case Logo = 'logo';
    case Login = 'login';

    public function page(): AdminPage
    {
        return match ($this) {
            self::Logo => AdminPage::GeneralSettings,
            self::Login => AdminPage::LoginSettings,
        };
    }

    public function setting(): string
    {
        return match ($this) {
            self::Logo => 'logo',
            self::Login => 'image_connexion',
        };
    }
}
