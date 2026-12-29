<?php

declare(strict_types=1);

namespace App\Administration;

use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/** Sur un site de démonstration (réglage « ActiveModeDemo »), l'administration et les comptes se consultent sans pouvoir être modifiés. */
#[AsEventListener(KernelEvents::REQUEST, priority: self::AFTER_FIREWALL)]
final readonly class DemoModeListener
{
    private const AFTER_FIREWALL = 5;
    private const PROTECTED = '#^/api/(admin|account)(/|$)#';
    private const MESSAGE = "Vous êtes dans une version de démonstration de GRR. Certaines fonctions ont été volontairement bridées. C'est le cas pour l'opération que vous avez tenté d'effectuer.";

    public function __construct(private Settings $settings)
    {
    }

    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if ($event->isMainRequest() && !$request->isMethodSafe() && preg_match(self::PROTECTED, $request->getPathInfo()) && $this->settings->bool('ActiveModeDemo')) {
            throw new ApiProblem(403, self::MESSAGE);
        }
    }
}
