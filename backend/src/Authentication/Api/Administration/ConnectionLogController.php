<?php

declare(strict_types=1);

namespace App\Authentication\Api\Administration;

use App\Administration\AdminGuard;
use App\Administration\AdminPage;
use App\Authentication\SessionLog;
use App\Settings\Settings;
use App\User\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Qui est connecté, et qui l'a été. */
#[Route('/api/admin/connections')]
final readonly class ConnectionLogController
{
    public function __construct(private AdminGuard $guard, private SessionLog $log, private Settings $settings)
    {
    }

    #[Route(methods: ['GET'])]
    public function show(#[CurrentUser] ?User $user): JsonResponse
    {
        $this->guard->open(AdminPage::ConnectionLog, $user);
        $sessions = $this->log->all();
        // Tout le monde peut administrer un site de démonstration : ne pas y montrer d'où viennent les visiteurs
        $isDemo = $this->settings->bool('ActiveModeDemo');

        return new JsonResponse([
            'connected' => $this->log->connected(),
            'sessions' => $isDemo ? array_map(static fn (array $session): array => [...$session, 'ip' => null, 'userAgent' => null, 'referer' => null], $sessions) : $sessions,
        ]);
    }

    #[Route('/{login}', methods: ['DELETE'])]
    public function disconnect(string $login, #[CurrentUser] ?User $user): JsonResponse
    {
        $this->guard->open(AdminPage::ConnectionLog, $user);
        $this->log->closeAllOf($login);

        return new JsonResponse(null, 204);
    }
}
