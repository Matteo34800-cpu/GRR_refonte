<?php

declare(strict_types=1);

namespace App\Resource\Api;

use App\Access\PlaceVoter;
use App\Resource\AccessLists;
use App\Resource\Area;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final readonly class AreaController
{
    /** Personnes qui ont des droits particuliers sur le domaine. */
    #[Route('/api/areas/{id:area}/access', requirements: ['id' => Requirement::DIGITS], methods: ['GET'])]
    #[IsGranted(PlaceVoter::ADMINISTER, 'area')]
    public function access(Area $area, AccessLists $lists): JsonResponse
    {
        return new JsonResponse([
            'name' => $area->name(),
            'isRestricted' => $area->isRestricted(),
            'administrators' => $lists->areaAdministrators($area),
            'members' => $lists->areaMembers($area),
        ]);
    }
}
