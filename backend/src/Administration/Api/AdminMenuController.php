<?php

declare(strict_types=1);

namespace App\Administration\Api;

use App\Account\AccountRequests;
use App\Administration\AdminGuard;
use App\Administration\AdminPage;
use App\Administration\GrrWebsite;
use App\Settings\Settings;
use App\User\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final readonly class AdminMenuController
{
    #[Route('/api/admin/menu', methods: ['GET'])]
    public function __invoke(#[CurrentUser] ?User $user, AdminGuard $guard, Settings $settings, AccountRequests $requests): JsonResponse
    {
        $access = $guard->open(AdminPage::Dashboard, $user);

        return new JsonResponse([
            'pages' => array_values(array_map(
                static fn (AdminPage $page): string => $page->value,
                array_filter(AdminPage::cases(), static fn (AdminPage $page): bool => $page->isOpenTo($access, $settings)),
            )),
            'pendingAccountRequests' => $requests->countPending($access),
            'version' => GrrWebsite::INSTALLED_VERSION,
        ]);
    }
}
