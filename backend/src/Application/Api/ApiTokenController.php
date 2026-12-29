<?php

declare(strict_types=1);

namespace App\Application\Api;

use App\Administration\AdminPage;
use App\PublicApi\AccessTokens;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted(AdminPage::InternalApplications->value)]
final readonly class ApiTokenController
{
    #[Route('/api/admin/api-tokens', methods: ['DELETE'])]
    public function revokeAll(AccessTokens $tokens): JsonResponse
    {
        $tokens->revokeAll();

        return new JsonResponse(null, 204);
    }
}
