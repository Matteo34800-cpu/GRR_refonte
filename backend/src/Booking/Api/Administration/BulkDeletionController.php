<?php

declare(strict_types=1);

namespace App\Booking\Api\Administration;

use App\Access\AccessLevel;
use App\Access\UserAccess;
use App\Administration\AdminPage;
use App\Booking\BookingPurge;
use App\Resource\Area;
use App\Resource\AreaRepository;
use App\Shared\Api\ApiProblem;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Efface définitivement les réservations d'une période, dans les domaines que cette personne administre. */
#[Route('/api/admin/bulk-deletion')]
#[IsGranted(AdminPage::BulkDeletion->value)]
final readonly class BulkDeletionController
{
    public function __construct(private AreaRepository $areas, private BookingPurge $purge)
    {
    }

    #[Route(methods: ['GET'])]
    public function areas(UserAccess $access): JsonResponse
    {
        return new JsonResponse(array_map(
            static fn (Area $area): array => ['id' => $area->id(), 'name' => $area->name()],
            $this->administered($access),
        ));
    }

    /** Nombre de réservations qui seraient effacées, par domaine. */
    #[Route('/preview', methods: ['POST'])]
    public function preview(#[MapRequestPayload] DeletionPeriod $period, UserAccess $access): JsonResponse
    {
        [$areaIds, $start, $end] = $this->read($period, $access);
        $counts = $this->purge->countBetween($areaIds, $start, $end);

        return new JsonResponse(array_map(static fn (int $id): array => ['areaId' => $id, 'count' => $counts[$id] ?? 0], $areaIds));
    }

    #[Route(methods: ['POST'])]
    public function delete(#[MapRequestPayload] DeletionPeriod $period, UserAccess $access): JsonResponse
    {
        return new JsonResponse(['deleted' => $this->purge->between(...$this->read($period, $access))]);
    }

    /**
     * @return array{non-empty-list<int>, ?int, ?int} domaines, puis début et fin de la période
     */
    private function read(DeletionPeriod $period, UserAccess $access): array
    {
        $areaIds = array_values(array_intersect(array_map(static fn (Area $area): int => $area->id(), $this->administered($access)), $period->areas));
        if ([] === $areaIds) {
            throw new ApiProblem(422, 'admin_delete_entry_aucun_domaine');
        }

        return [$areaIds, $period->firstDay?->getTimestamp(), $period->lastDay?->modify('+1 day')->getTimestamp()];
    }

    /** @return list<Area> */
    private function administered(UserAccess $access): array
    {
        return array_values(array_filter($this->areas->inDisplayOrder(), static fn (Area $area): bool => $access->levelOnArea($area)->atLeast(AccessLevel::AreaAdministrator)));
    }
}
