<?php

declare(strict_types=1);

namespace App\Installation;

use App\Shared\Api\ApiProblem;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;

/** Sans base configurée, rien d'autre que l'installation ne peut répondre : passe avant la session et la connexion. */
#[AsEventListener(priority: 512)]
final readonly class InstallationRequired
{
    public const PATH = '/api/installation';

    public function __construct(private Installation $installation)
    {
    }

    public function __invoke(RequestEvent $event): void
    {
        $path = $event->getRequest()->getPathInfo();
        if ($event->isMainRequest() && str_starts_with($path, '/api/') && !str_starts_with($path, self::PATH) && !$this->installation->isConfigured()) {
            throw new ApiProblem(503, 'not_installed');
        }
    }
}
