<?php

declare(strict_types=1);

namespace App\Maintenance\Api;

use App\Administration\AdminGuard;
use App\Administration\AdminPage;
use App\Maintenance\ServerInformation;
use App\User\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final readonly class InformationController
{
    #[Route('/api/admin/information', methods: ['GET'])]
    public function __invoke(#[CurrentUser] ?User $user, AdminGuard $guard, ServerInformation $information): JsonResponse
    {
        $guard->open(AdminPage::Information, $user);

        return new JsonResponse($information->all());
    }
}
