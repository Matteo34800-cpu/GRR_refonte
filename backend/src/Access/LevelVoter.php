<?php

declare(strict_types=1);

namespace App\Access;

use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Niveau atteint quelque part dans GRR : #[IsGranted(LevelVoter::ADMINISTRATOR)].
 *
 * @extends Voter<string, null>
 */
final class LevelVoter extends Voter
{
    public const ADMINISTRATOR = 'LEVEL_ADMINISTRATOR';

    public function __construct(private readonly CurrentAccess $access)
    {
    }

    public function supportsAttribute(string $attribute): bool
    {
        return self::ADMINISTRATOR === $attribute;
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $this->supportsAttribute($attribute);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        return AccessLevel::Administrator === $this->access->of($token->getUser())->highestLevel();
    }
}
