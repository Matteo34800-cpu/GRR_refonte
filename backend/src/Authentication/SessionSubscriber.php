<?php

declare(strict_types=1);

namespace App\Authentication;

use App\User\User;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;
use Symfony\Component\Security\Http\Event\LogoutEvent;

/** Relie la session Symfony au journal des connexions. */
final readonly class SessionSubscriber implements EventSubscriberInterface
{
    /** Juste après le pare-feu (priorité 8), qui identifie l'utilisateur. */
    private const AFTER_FIREWALL = 7;
    /** Après la régénération de l'identifiant de session, et avant sa destruction. */
    private const AFTER_SESSION_MIGRATION = -10;
    private const BEFORE_INVALIDATION = 10;

    public function __construct(
        private SessionLog $log,
        private LoginRestrictions $restrictions,
        private TokenStorageInterface $tokens,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['endExpiredSession', self::AFTER_FIREWALL],
            LoginSuccessEvent::class => ['openLog', self::AFTER_SESSION_MIGRATION],
            LogoutEvent::class => ['closeLog', self::BEFORE_INVALIDATION],
        ];
    }

    public function endExpiredSession(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || self::isStateless($request) || !$request->hasPreviousSession()) {
            return;
        }
        $user = $this->tokens->getToken()?->getUser();
        if ($user instanceof User && !($this->restrictions->allowsOpenSession($user) && $this->log->extend($request))) {
            $this->tokens->setToken(null);
            $request->getSession()->invalidate();
        }
    }

    public function openLog(LoginSuccessEvent $event): void
    {
        $user = $event->getUser();
        if ($user instanceof User && !self::isStateless($event->getRequest())) {
            $this->log->open($user, $event->getRequest());
        }
    }

    /** Les autres applications s'identifient à chaque requête : elles n'ont pas de session. */
    private static function isStateless(Request $request): bool
    {
        return $request->attributes->getBoolean('_stateless');
    }

    public function closeLog(LogoutEvent $event): void
    {
        if ($event->getToken() && $event->getRequest()->hasPreviousSession()) {
            $this->log->close($event->getRequest());
        }
    }
}
