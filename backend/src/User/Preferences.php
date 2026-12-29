<?php

declare(strict_types=1);

namespace App\User;

use App\Localization\Locales;
use App\Settings\Theme;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;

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
        public string $listType = '',
        public int $site = 0,
        public int $area = 0,
        public int $room = 0,
        public string $theme = '',
        public string $locale = '',
    ) {
    }

    /** @throws ApiProblem si un choix n'existe pas ; vide, il laisse celui de l'administrateur */
    public static function fromPayload(Payload $payload): self
    {
        $preferences = new self(
            $payload->string('listType'),
            $payload->int('site'),
            $payload->int('area'),
            $payload->int('room'),
            $payload->string('theme'),
            $payload->string('locale'),
        );
        $isKnown = \in_array($preferences->listType, ['', ...self::LIST_TYPES], true)
            && ('' === $preferences->theme || null !== Theme::tryFrom($preferences->theme))
            && ('' === $preferences->locale || Locales::exists($preferences->locale));

        return $isKnown ? $preferences : throw new ApiProblem(400, 'invalid_parameters');
    }
}
