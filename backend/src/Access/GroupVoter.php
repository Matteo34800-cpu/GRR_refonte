<?php

declare(strict_types=1);

namespace App\Access;

use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/** @extends Voter<string, Group> */
final class GroupVoter extends Voter
{
    public const CHANGE_MEMBERS = 'GROUP_CHANGE_MEMBERS';

    public function __construct(private readonly CurrentAccess $access, private readonly Grants $grants)
    {
    }

    public function supportsAttribute(string $attribute): bool
    {
        return self::CHANGE_MEMBERS === $attribute;
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $this->supportsAttribute($attribute) && $subject instanceof Group;
    }

    /** Un gestionnaire d'utilisateurs pourrait sinon se donner lui-même les droits d'un groupe administrateur. */
    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        return AccessLevel::Administrator === $this->access->of($token->getUser())->highestLevel()
            || !\in_array($subject->id(), $this->grants->powerfulGroups(), true);
    }
}
