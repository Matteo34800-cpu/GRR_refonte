<?php

declare(strict_types=1);

namespace App\Access;

use App\Resource\Area;
use App\Resource\Room;
use App\Settings\Settings;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Pouvoirs d'une personne sur un domaine ou une ressource.
 *
 * @extends Voter<string, Area|Room>
 */
final class PlaceVoter extends Voter
{
    public const SEE = 'PLACE_SEE';
    public const ADMINISTER = 'PLACE_ADMINISTER';
    /** Régler les ressources, à partir du niveau choisi dans la configuration générale. */
    public const CONFIGURE_ROOMS = 'PLACE_CONFIGURE_ROOMS';
    public const DELETE_AREA = 'PLACE_DELETE_AREA';

    public function __construct(private readonly CurrentAccess $access, private readonly Settings $settings)
    {
    }

    public function supportsAttribute(string $attribute): bool
    {
        return \in_array($attribute, [self::SEE, self::ADMINISTER, self::CONFIGURE_ROOMS, self::DELETE_AREA], true);
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $this->supportsAttribute($attribute) && ($subject instanceof Area || $subject instanceof Room);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $access = $this->access->of($token->getUser());
        $level = $subject instanceof Room ? $access->levelOn($subject) : $access->levelOnArea($subject);

        return match ($attribute) {
            self::SEE => ($level->atLeast(AccessLevel::AreaAdministrator) || $access->canSeeArea($subject instanceof Room ? $subject->area() : $subject))
                && ($subject instanceof Area || $access->canSeeRoom($subject)),
            self::ADMINISTER => $level->atLeast(AccessLevel::AreaAdministrator) && ($subject instanceof Area || $access->canSeeRoom($subject)),
            self::CONFIGURE_ROOMS => $level->atLeast($this->settings->int('acces_config') ?: AccessLevel::RoomManager),
            self::DELETE_AREA => $level->atLeast(AccessLevel::SiteAdministrator),
            default => false,
        };
    }
}
