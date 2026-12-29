<?php

declare(strict_types=1);

namespace App\Booking\Api\Administration;

use App\Administration\AdminPage;
use App\Booking\BookingType;
use App\Booking\BookingTypeDetails;
use App\Booking\BookingTypeRepository;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/admin/booking-types')]
#[IsGranted(AdminPage::BookingTypes->value)]
final readonly class BookingTypeController
{
    public function __construct(
        private BookingTypeRepository $types,
        private Settings $settings,
        private EntityManagerInterface $entityManager,
    ) {
    }

    #[Route(methods: ['GET'])]
    public function list(): JsonResponse
    {
        $types = $this->types->findBy([], ['position' => 'ASC', 'letter' => 'ASC']);

        return new JsonResponse([
            'types' => array_map(fn (BookingType $type): array => [
                'id' => $type->id(),
                ...get_object_vars($type->details()),
                'whyKept' => $this->whyKept($type, \count($types)),
            ], $types),
            'missingLetters' => $this->types->missingLetters(),
        ]);
    }

    #[Route(methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $details = BookingTypeDetails::fromPayload(Payload::of($request));
        $this->denyTakenLetter($details->letter);
        $type = new BookingType($details);
        $this->entityManager->persist($type);
        $this->entityManager->flush();

        return new JsonResponse(['id' => $type->id()], 201);
    }

    #[Route('/{id:type}', requirements: ['id' => Requirement::DIGITS], methods: ['PUT'])]
    public function update(BookingType $type, Request $request): JsonResponse
    {
        $details = BookingTypeDetails::fromPayload(Payload::of($request));
        $this->denyTakenLetter($details->letter, $type);
        $this->entityManager->wrapInTransaction(function () use ($type, $details): void {
            if ($type->letter() !== $details->letter) {
                // Les réservations ne connaissent leur type que par sa lettre
                $this->types->replace($type->letter(), $details->letter);
            }
            $type->configure($details);
        });

        return new JsonResponse(null, 204);
    }

    #[Route('/{id:type}', requirements: ['id' => Requirement::DIGITS], methods: ['DELETE'])]
    public function delete(BookingType $type): JsonResponse
    {
        $reason = $this->whyKept($type, $this->types->count()) ?? ($this->types->isUsed($type) ? 'admin_msg_type_suppr_impossible' : null);
        if (null !== $reason) {
            throw new ApiProblem(409, $reason);
        }
        $this->types->remove($type);

        return new JsonResponse(null, 204);
    }

    /** Supprime un type après avoir donné l'autre à ses réservations. */
    #[Route('/{id:type}/merge', requirements: ['id' => Requirement::DIGITS], methods: ['POST'])]
    public function merge(BookingType $type, Request $request): JsonResponse
    {
        $target = $this->types->find(Payload::of($request)->int('into')) ?? throw new ApiProblem(404, 'invalid_parameters');
        if ($type === $target) {
            throw new ApiProblem(422, 'admin_msg_types_fusion_identiques');
        }
        if (null !== $reason = $this->whyKept($type, $this->types->count())) {
            throw new ApiProblem(409, $reason);
        }
        $this->entityManager->wrapInTransaction(function () use ($type, $target): void {
            $this->types->replace($type->letter(), $target->letter());
            $this->types->remove($type);
        });

        return new JsonResponse(null, 204);
    }

    /** @return ?string raison pour laquelle GRR a besoin de ce type */
    private function whyKept(BookingType $type, int $typeCount): ?string
    {
        return match (true) {
            $typeCount <= 1 => 'admin_msg_type_suppr_dernier',
            $type->id() === $this->settings->int('demande_resa_type') => 'admin_msg_type_suppr_demande',
            default => null,
        };
    }

    private function denyTakenLetter(string $letter, ?BookingType $current = null): void
    {
        $owner = $this->types->findOneBy(['letter' => $letter]);
        if (null !== $owner && $owner !== $current) {
            throw new ApiProblem(409, 'admin_msg_type_lettre_existe');
        }
    }
}
