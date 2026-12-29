<?php

declare(strict_types=1);

namespace App\Authentication;

use App\Shared\Api\ApiProblem;
use App\User\User;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

/** Tant qu'une personne n'a pas changé un mot de passe jugé trop faible, elle ne peut rien faire d'autre. */
#[AsEventListener(KernelEvents::REQUEST, priority: self::AFTER_FIREWALL)]
final readonly class PasswordChangeListener
{
    private const AFTER_FIREWALL = 6;
    private const ALWAYS_OPEN = '#^/api/(config|translations|images|pages|me|logout|account(/password)?$)#';

    public function __construct(private TokenStorageInterface $tokens)
    {
    }

    public function __invoke(RequestEvent $event): void
    {
        $user = $this->tokens->getToken()?->getUser();
        if ($event->isMainRequest() && $user instanceof User && $user->mustChangePassword() && !preg_match(self::ALWAYS_OPEN, $event->getRequest()->getPathInfo())) {
            throw new ApiProblem(403, 'user_change_pwd_obligatoire');
        }
    }
}
