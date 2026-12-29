<?php

declare(strict_types=1);

namespace App\Administration\Api;

use App\Access\UserAccess;
use App\Account\AccountRequests;
use App\Administration\AdminPages;
use App\Administration\GrrWebsite;
use App\Shared\Api\ApiProblem;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final readonly class AdminMenuController
{
    /** Pages ouvertes à cette personne ; refusé s'il n'y en a aucune. */
    #[Route('/api/admin/menu', methods: ['GET'])]
    public function __invoke(UserAccess $access, AdminPages $adminPages, AccountRequests $requests): JsonResponse
    {
        $pages = $adminPages->openTo($access);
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
