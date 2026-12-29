<?php

declare(strict_types=1);

namespace App\Authentication;

use App\Authentication\TwoFactor\TwoFactor;
use App\Authentication\TwoFactor\TwoFactorRequired;
use App\PublicApi\PasswordAuthenticator;
use App\User\User;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/** Applique les restrictions après la vérification du mot de passe, pour ne rien révéler sur le compte à un inconnu. */
final readonly class UserChecker implements UserCheckerInterface
{
    private const PASSWORD_ROUTES = ['api_login', PasswordAuthenticator::ROUTE];

    public function __construct(
        private LoginRestrictions $restrictions,
        private WeakPasswords $weakPasswords,
        private TwoFactor $twoFactor,
        private RequestStack $requests,
    ) {
    }

    public function checkPreAuth(UserInterface $user): void
    {
    }

    public function checkPostAuth(UserInterface $user, ?TokenInterface $token = null): void
    {
        $request = $this->requests->getMainRequest();
        if (!$user instanceof User || null === $request) {
            return;
        }
        $this->restrictions->checkLogin($user, (string) $request->getClientIp());
        // Ouvrir la session une fois le code vérifié repasse par ici, sans mot de passe
        if (!\in_array($request->attributes->get('_route'), self::PASSWORD_ROUTES, true)) {
            return;
        }
        if ($user->isLocal()) {
            $this->weakPasswords->flag($user, $request->getPayload()->getString('password'));
        }
        if ($this->twoFactor->isRequiredFor($user, $request)) {
            throw new TwoFactorRequired($user);
        }
    }
}
