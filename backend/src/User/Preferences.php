<?php

declare(strict_types=1);

namespace App\User;

use App\Localization\Locales;
use App\Settings\Theme;
use Symfony\Component\Validator\Constraints as Assert;

/** Affichage choisi par une personne. Un texte vide ou zéro laisse le choix de l'administrateur. */
final readonly class Preferences
{
    public const LIST_TYPES = ['list', 'select', 'item'];

    /**
     * @param string $listType présentation des domaines et ressources dans le menu : une de LIST_TYPES
     * @param int    $site     -1 : aucun en particulier
     * @param int    $area     -1 : aucun en particulier
     * @param int    $room     identifiant, ou nombre négatif pour une vue de tout le domaine (voir App\Planning\HomePage)
     */
    public function __construct(
        #[Assert\Choice(callback: 'listTypes', message: 'invalid_parameters')]
        public string $listType = '',
        public int $site = 0,
        public int $area = 0,
        public int $room = 0,
        #[Assert\Choice(callback: 'themes', message: 'invalid_parameters')]
        public string $theme = '',
        #[Assert\Choice(callback: 'locales', message: 'invalid_parameters')]
        public string $locale = '',
    ) {
    }

    /** @return list<string> */
    public static function listTypes(): array
    {
        return ['', ...self::LIST_TYPES];
    }

    /** @return list<string> */
    public static function themes(): array
    {
        return ['', ...array_column(Theme::cases(), 'value')];
    }

    /** @return list<string> */
    public static function locales(): array
    {
        return ['', ...Locales::codes()];
    }
}
