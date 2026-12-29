<?php

declare(strict_types=1);

namespace App\Booking\Api\Administration;

use App\Access\AccessLevel;
use App\Administration\AdminGuard;
use App\Administration\AdminPage;
use App\Booking\BookingType;
use App\Booking\BookingTypeRepository;
use App\Resource\Area;
use App\Resource\AreaRepository;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;
use App\User\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Types de réservation proposés dans un domaine. */
#[Route('/api/admin/areas/{id}/booking-types', requirements: ['id' => Requirement::DIGITS])]
final readonly class AreaTypesController
{
    public function __construct(private AdminGuard $guard, private AreaRepository $areas, private BookingTypeRepository $types, private EntityManagerInterface $entityManager)
    {
    }

    #[Route(methods: ['GET'])]
    public function show(int $id, #[CurrentUser] ?User $user): JsonResponse
    {
        $area = $this->open($id, $user);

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
    public function update(int $id, Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        $area = $this->open($id, $user);
        $payload = Payload::of($request);
        $used = array_values(array_intersect($payload->ints('used'), array_map(static fn (BookingType $type): int => $type->id(), $this->types->findAll())));
        $default = $payload->optionalInt('default');
        if ([] === $used) {
            throw new ApiProblem(422, 'def_type_non_valide');
        }
        if (null !== $default && !\in_array($default, $used, true)) {
            throw new ApiProblem(422, 'admin_msg_type_defaut_invalide');
        }
        $this->entityManager->wrapInTransaction(function () use ($area, $used, $default): void {
            $this->types->useIn($area, $used);
            $area->offerByDefault($default);
        });

        return new JsonResponse(null, 204);
    }

    private function open(int $id, ?User $user): Area
    {
        $access = $this->guard->open(AdminPage::Rooms, $user);
        $area = $this->areas->find($id) ?? throw new ApiProblem(404, 'ressource_ou_domaine_non_defini');

        return $access->levelOnArea($area)->atLeast(AccessLevel::AreaAdministrator) ? $area : throw new ApiProblem(403, 'norights');
    }
}
