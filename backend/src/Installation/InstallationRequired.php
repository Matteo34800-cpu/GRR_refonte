<?php

declare(strict_types=1);

namespace App\Installation;

use App\Shared\Api\ApiProblem;
use App\Upgrade\DatabaseUpgrade;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;

/** Sans base configurée ou à jour, seules les pages d'installation et de mise à jour répondent : passe avant la session et la connexion. */
#[AsEventListener(priority: 512)]
final readonly class InstallationRequired
{
    public const PATH = '/api/installation';

    public function __construct(private Installation $installation, private DatabaseUpgrade $upgrade)
    {
    }

    public function __invoke(RequestEvent $event): void
    {
        $path = $event->getRequest()->getPathInfo();
        if (!$event->isMainRequest() || !str_starts_with($path, '/api/') || str_starts_with($path, self::PATH)) {
            return;
        }
        if (!$this->installation->isConfigured()) {
            throw new ApiProblem(503, 'not_installed');
        }
        if ($this->upgrade->isNeeded()) {
            throw new ApiProblem(503, 'update_required');
        }
    }
}
