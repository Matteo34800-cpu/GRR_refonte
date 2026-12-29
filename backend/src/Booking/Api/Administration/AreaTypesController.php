<?php

declare(strict_types=1);

namespace App\Booking\Api\Administration;

use App\Access\PlaceVoter;
use App\Administration\AdminPage;
use App\Booking\BookingType;
use App\Booking\BookingTypeRepository;
use App\Resource\Area;
use App\Shared\Api\ApiProblem;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Types de réservation proposés dans un domaine. */
#[Route('/api/admin/areas/{id:area}/booking-types', requirements: ['id' => Requirement::DIGITS])]
#[IsGranted(AdminPage::Rooms->value)]
#[IsGranted(PlaceVoter::ADMINISTER, 'area')]
final readonly class AreaTypesController
{
    public function __construct(private BookingTypeRepository $types, private EntityManagerInterface $entityManager)
    {
    }

    #[Route(methods: ['GET'])]
    public function show(Area $area): JsonResponse
    {
        return new JsonResponse([
            'areaName' => $area->name(),
            'types' => array_map(
                static fn (BookingType $type): array => ['id' => $type->id(), ...get_object_vars($type->details())],
                $this->types->findBy([], ['position' => 'ASC', 'letter' => 'ASC']),
            ),
            'used' => array_map(static fn (BookingType $type): int => $type->id(), $this->types->usedIn($area)),
            'default' => $area->defaultBookingType() > 0 ? $area->defaultBookingType() : null,
        ]);
    }

    #[Route(methods: ['PUT'])]
    public function update(Area $area, #[MapRequestPayload] OfferedTypes $offered): JsonResponse
    {
        $used = array_values(array_intersect(array_unique($offered->used), array_map(static fn (BookingType $type): int => $type->id(), $this->types->findAll())));
        if ([] === $used) {
            throw new ApiProblem(422, 'def_type_non_valide');
        }
        if (null !== $offered->default && !\in_array($offered->default, $used, true)) {
            throw new ApiProblem(422, 'admin_msg_type_defaut_invalide');
        }
        $this->entityManager->wrapInTransaction(function () use ($area, $used, $offered): void {
            $this->types->useIn($area, $used);
            $area->offerByDefault($offered->default);
        });

        return new JsonResponse(null, 204);
    }
}
