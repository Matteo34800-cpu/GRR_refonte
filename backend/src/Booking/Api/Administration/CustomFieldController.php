<?php

declare(strict_types=1);

namespace App\Booking\Api\Administration;

use App\Access\PlaceVoter;
use App\Administration\AdminPage;
use App\Booking\BookingRepository;
use App\Booking\CustomField;
use App\Booking\CustomFieldDetails;
use App\Resource\Area;
use App\Resource\AreaRepository;
use App\Shared\Api\ApiProblem;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/admin/custom-fields')]
#[IsGranted(AdminPage::CustomFields->value)]
final readonly class CustomFieldController
{
    public function __construct(private AreaRepository $areas, private EntityManagerInterface $entityManager, private AuthorizationCheckerInterface $authorization)
    {
    }

    /** Champs de chaque domaine que cette personne administre. */
    #[Route(methods: ['GET'])]
    public function list(): JsonResponse
    {
        $areas = array_filter($this->areas->inDisplayOrder(), fn (Area $area): bool => $this->authorization->isGranted(PlaceVoter::ADMINISTER, $area));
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
    public function create(#[MapRequestPayload] CustomFieldDetails $details, #[MapRequestPayload] CustomFieldArea $chosen): JsonResponse
    {
        $this->denyUnlessAdministrator($chosen->areaId);
        $this->entityManager->persist(new CustomField($chosen->areaId, $details->coherent()));
        $this->save();

        return new JsonResponse(null, 201);
    }

    #[Route('/{id:field}', requirements: ['id' => Requirement::DIGITS], methods: ['PUT'])]
    public function update(CustomField $field, #[MapRequestPayload] CustomFieldDetails $details): JsonResponse
    {
        $this->denyUnlessAdministrator($field->areaId());
        $field->configure($details->coherent());
        $this->save();

        return new JsonResponse(null, 204);
    }

    #[Route('/{id:field}', requirements: ['id' => Requirement::DIGITS], methods: ['DELETE'])]
    public function delete(CustomField $field, BookingRepository $bookings): JsonResponse
    {
        $this->denyUnlessAdministrator($field->areaId());
        $this->entityManager->wrapInTransaction(function () use ($field, $bookings): void {
            $bookings->forgetCustomField($field);
            $this->entityManager->remove($field);
        });

        return new JsonResponse(null, 204);
    }

    private function denyUnlessAdministrator(int $areaId): void
    {
        $area = $this->areas->find($areaId) ?? throw new ApiProblem(404, 'admin_overload_introuvable');
        if (!$this->authorization->isGranted(PlaceVoter::ADMINISTER, $area)) {
            throw new AccessDeniedException();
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
