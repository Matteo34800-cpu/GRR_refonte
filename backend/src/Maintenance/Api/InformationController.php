<?php

declare(strict_types=1);

namespace App\Maintenance\Api;

use App\Administration\AdminPage;
use App\Maintenance\ServerInformation;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted(AdminPage::Information->value)]
final readonly class InformationController
{
    #[Route('/api/admin/information', methods: ['GET'])]
    public function __invoke(ServerInformation $information): JsonResponse
    {
        return new JsonResponse($information->all());
    }
}
