<?php

declare(strict_types=1);

namespace App\Settings;

/** Images choisies par l'administrateur et visibles avant la connexion. */
enum PublicImage: string
{
    case Logo = 'logo';
    case Login = 'login';

    public function setting(): string
    {
        return match ($this) {
            self::Logo => 'logo',
            self::Login => 'image_connexion',
        };
    }
}
