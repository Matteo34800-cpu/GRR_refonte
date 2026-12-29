<?php

declare(strict_types=1);

namespace App\Booking\Api\Administration;

use App\Access\AccessLevel;
use App\Administration\AdminGuard;
use App\Administration\AdminPage;
use App\Booking\BookingRepository;
use App\Booking\CustomField;
use App\Booking\CustomFieldDetails;
use App\Resource\Area;
use App\Resource\AreaRepository;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;
use App\User\User;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/admin/custom-fields')]
final readonly class CustomFieldController
{
    public function __construct(private AdminGuard $guard, private AreaRepository $areas, private EntityManagerInterface $entityManager)
    {
    }

    /** Champs de chaque domaine que cette personne administre. */
    #[Route(methods: ['GET'])]
    public function list(#[CurrentUser] ?User $user): JsonResponse
    {
        $access = $this->guard->open(AdminPage::CustomFields, $user);
        $areas = array_filter($this->areas->inDisplayOrder(), static fn (Area $area): bool => $access->levelOnArea($area)->atLeast(AccessLevel::AreaAdministrator));
        $fields = $this->entityManager->getRepository(CustomField::class);

        return new JsonResponse(array_values(array_map(static fn (Area $area): array => [
            'id' => $area->id(),
            'name' => $area->name(),
            'fields' => array_map(
                static fn (CustomField $field): array => ['id' => $field->id(), ...get_object_vars($field->details())],
                $fields->findBy(['areaId' => $area->id()], ['name' => 'ASC']),
            ),
        ], $areas)));
    }

    #[Route(methods: ['POST'])]
    public function create(Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        $payload = Payload::of($request);
        $this->denyUnlessAdministrator($payload->int('areaId'), $user);
        $this->entityManager->persist(new CustomField($payload->int('areaId'), CustomFieldDetails::fromPayload($payload)));
        $this->save();

        return new JsonResponse(null, 201);
    }

    #[Route('/{id}', requirements: ['id' => Requirement::DIGITS], methods: ['PUT'])]
    public function update(int $id, Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        $this->open($id, $user)->configure(CustomFieldDetails::fromPayload(Payload::of($request)));
        $this->save();

        return new JsonResponse(null, 204);
    }

    #[Route('/{id}', requirements: ['id' => Requirement::DIGITS], methods: ['DELETE'])]
    public function delete(int $id, #[CurrentUser] ?User $user, BookingRepository $bookings): JsonResponse
    {
        $field = $this->open($id, $user);
        $this->entityManager->wrapInTransaction(function () use ($field, $bookings): void {
            $bookings->forgetCustomField($field);
            $this->entityManager->remove($field);
        });

        return new JsonResponse(null, 204);
    }

    private function open(int $id, ?User $user): CustomField
    {
        $field = $this->entityManager->find(CustomField::class, $id);
        $this->denyUnlessAdministrator($field?->areaId() ?? 0, $user);

        return $field ?? throw new ApiProblem(404, 'admin_overload_introuvable');
    }

    private function denyUnlessAdministrator(int $areaId, ?User $user): void
    {
        $access = $this->guard->open(AdminPage::CustomFields, $user);
        $area = $this->areas->find($areaId) ?? throw new ApiProblem(404, 'admin_overload_introuvable');
        if (!$access->levelOnArea($area)->atLeast(AccessLevel::AreaAdministrator)) {
            throw new ApiProblem(403, 'norights');
        }
    }

    private function save(): void
    {
        try {
            $this->entityManager->flush();
        } catch (UniqueConstraintViolationException) {
            throw new ApiProblem(409, 'admin_overload_nom_existe');
        }
    }
}
