<?php

declare(strict_types=1);

namespace App\Application\Api;

use App\Administration\AdminGuard;
use App\Administration\AdminPage;
use App\PublicApi\AccessTokens;
use App\User\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final readonly class ApiTokenController
{
    #[Route('/api/admin/api-tokens', methods: ['DELETE'])]
    public function revokeAll(#[CurrentUser] ?User $user, AdminGuard $guard, AccessTokens $tokens): JsonResponse
    {
        $guard->open(AdminPage::InternalApplications, $user);
        $tokens->revokeAll();

        return new JsonResponse(null, 204);
    }
}
