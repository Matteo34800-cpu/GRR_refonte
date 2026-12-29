<?php

declare(strict_types=1);

namespace App\Authentication;

use App\Settings\Settings;
use App\User\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Ouvre l'application aux personnes connectées, et à tout le monde quand la connexion n'est pas obligatoire.
 *
 * @extends Voter<string, mixed>
 */
final class ApplicationAccessVoter extends Voter
{
    public const ACCESS = 'APPLICATION_ACCESS';

    public function __construct(private readonly Settings $settings)
    {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::ACCESS === $attribute;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        return $token->getUser() instanceof User || !$this->settings->bool('authentification_obli', true);
    }
}
