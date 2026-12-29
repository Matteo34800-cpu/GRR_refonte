<?php

declare(strict_types=1);

namespace App\Authentication;

use App\User\User;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/** Applique les restrictions après la vérification du mot de passe, pour ne rien révéler sur le compte à un inconnu. */
final readonly class UserChecker implements UserCheckerInterface
{
    public function __construct(private LoginRestrictions $restrictions, private RequestStack $requests)
    {
    }

    public function checkPreAuth(UserInterface $user): void
    {
    }

    public function checkPostAuth(UserInterface $user, ?TokenInterface $token = null): void
    {
        if ($user instanceof User) {
            $this->restrictions->checkLogin($user, (string) $this->requests->getMainRequest()?->getClientIp());
        }
    }
}
