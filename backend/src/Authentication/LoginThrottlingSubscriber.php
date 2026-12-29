<?php

declare(strict_types=1);

namespace App\Authentication;

use App\PublicApi\TokenAuthenticator;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Event\CheckPassportEvent;
use Symfony\Component\Security\Http\Event\LoginFailureEvent;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

final readonly class LoginThrottlingSubscriber implements EventSubscriberInterface
{
    /** Avant la lecture du compte et la vérification du mot de passe. */
    private const BEFORE_CREDENTIALS = 2080;

    public function __construct(private LoginAttempts $attempts, private RequestStack $requests)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            CheckPassportEvent::class => ['refuseBlockedLogin', self::BEFORE_CREDENTIALS],
            LoginFailureEvent::class => 'recordFailure',
            LoginSuccessEvent::class => 'forgetFailures',
        ];
    }

    public function refuseBlockedLogin(CheckPassportEvent $event): void
    {
        if ($this->attempts->isBlocked($this->ip(), $this->login($event->getPassport()))) {
            throw new CustomUserMessageAuthenticationException('compte_bloque_echecs', ['%duree%' => $this->attempts->blockMinutes()]);
        }
    }

    public function recordFailure(LoginFailureEvent $event): void
    {
        // Seuls les identifiants incorrects comptent, pas les refus dus aux horaires, à l'adresse IP, etc.
        if ($event->getException() instanceof BadCredentialsException && $event->getPassport()) {
            $this->attempts->recordFailure($this->ip(), $this->login($event->getPassport()));
        }
    }

    public function forgetFailures(LoginSuccessEvent $event): void
    {
        // Un jeton de l'API passe ici à chaque requête, sans mot de passe
        if (!$event->getAuthenticator() instanceof TokenAuthenticator) {
            $this->attempts->clear($this->ip(), $this->login($event->getPassport()));
        }
    }

    private function login(Passport $passport): string
    {
        return $passport->getBadge(UserBadge::class)?->getUserIdentifier() ?? '';
    }

    private function ip(): string
    {
        return (string) $this->requests->getMainRequest()?->getClientIp();
    }
}
