<?php

declare(strict_types=1);

namespace App\Administration\Api;

use App\Access\UserAccessLoader;
use App\Account\AccountRequests;
use App\Administration\AdminPage;
use App\Administration\GrrWebsite;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\User\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final readonly class AdminMenuController
{
    #[Route('/api/admin/menu', methods: ['GET'])]
    public function __invoke(#[CurrentUser] ?User $user, UserAccessLoader $accessLoader, Settings $settings, AccountRequests $requests): JsonResponse
    {
        $access = $accessLoader->load($user);
        $pages = array_filter(AdminPage::cases(), static fn (AdminPage $page): bool => $page->isOpenTo($access, $settings));
        if ([] === $pages) {
            throw new ApiProblem(403, 'norights');
        }

        return new JsonResponse([
            'pages' => array_column($pages, 'value'),
            'pendingAccountRequests' => $requests->countPending($access),
            'version' => GrrWebsite::INSTALLED_VERSION,
        ]);
    }
}
