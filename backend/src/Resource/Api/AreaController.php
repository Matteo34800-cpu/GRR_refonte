<?php

declare(strict_types=1);

namespace App\Resource\Api;

use App\Access\AccessLevel;
use App\Access\UserAccessLoader;
use App\Resource\AccessLists;
use App\Resource\AreaRepository;
use App\Shared\Api\ApiProblem;
use App\User\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final readonly class AreaController
{
    /** Personnes qui ont des droits particuliers sur le domaine. */
    #[Route('/api/areas/{id}/access', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function access(int $id, #[CurrentUser] ?User $user, AreaRepository $areas, UserAccessLoader $accessLoader, AccessLists $lists): JsonResponse
    {
        $area = $areas->find($id) ?? throw new ApiProblem(404, 'ressource_ou_domaine_non_defini');
        if (!$accessLoader->load($user)->levelOnArea($area)->atLeast(AccessLevel::AreaAdministrator)) {
            throw new ApiProblem(403, 'norights');
        }

        return new JsonResponse([
            'name' => $area->name(),
            'isRestricted' => $area->isRestricted(),
            'administrators' => $lists->areaAdministrators($area),
            'members' => $lists->areaMembers($area),
        ]);
    }
}
