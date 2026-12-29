<?php

declare(strict_types=1);

namespace App\Settings;

/** Feuilles de style proposées. La valeur est le nom du fichier dans frontend/public/styles/themes. */
enum Theme: string
{
    case Standard = 'default';
    case NavyBlue = 'grand_bleu';
    case Green = 'vert';
    case Violet = 'violet';
    case Orange = 'orange';
    case Blue = 'bleu';
    case Red = 'rouge';
    case Pink = 'rose';
    case Neon = 'fluo';
    case Dark = 'sombre';
    /** Couleurs choisies dans l'administration. */
    case Custom = 'perso';

    public function label(): string
    {
        return match ($this) {
            self::Standard => 'Defaut',
            self::NavyBlue => 'Grand bleu',
            self::Green => 'Verdoyant',
            self::Violet => 'Violeta',
            self::Orange => 'Orange Talmont',
            self::Blue => 'Bleu Talmont',
            self::Red => 'Rouge Feu',
            self::Pink => 'Roseline',
            self::Neon => 'Jaune Fluo',
            self::Dark => 'Dark Mode',
            self::Custom => "Personnalisé via l'admin",
        };
    }

    /** @return list<array{id: string, name: string}> */
    public static function choices(): array
    {
        return array_map(static fn (self $theme): array => ['id' => $theme->value, 'name' => $theme->label()], self::cases());
    }
}
