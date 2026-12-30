<?php

declare(strict_types=1);

namespace App\Access;

use App\Settings\Settings;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Niveau atteint quelque part dans GRR : #[IsGranted(LevelVoter::MANAGER)].
 *
 * @extends Voter<string, null>
 */
final class LevelVoter extends Voter
{
    /** Gérer au moins une ressource. */
    public const MANAGER = 'LEVEL_MANAGER';
    /** Chercher dans les réservations, à partir du niveau choisi dans la configuration générale. */
    public const SEARCH = 'LEVEL_SEARCH';

    public function __construct(private readonly CurrentAccess $access, private readonly Settings $settings)
    {
    }

    public function supportsAttribute(string $attribute): bool
    {
        return \in_array($attribute, [self::MANAGER, self::SEARCH], true);
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $this->supportsAttribute($attribute);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $level = $this->access->of($token->getUser())->highestLevel();

        return match ($attribute) {
            self::MANAGER => $level->atLeast(AccessLevel::RoomManager),
            self::SEARCH => $level->atLeast($this->settings->int('allow_search_level')),
            default => false,
        };
    }
}
