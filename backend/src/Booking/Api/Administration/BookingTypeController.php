<?php

declare(strict_types=1);

namespace App\Booking\Api\Administration;

use App\Administration\AdminGuard;
use App\Administration\AdminPage;
use App\Booking\BookingType;
use App\Booking\BookingTypeDetails;
use App\Booking\BookingTypeRepository;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;
use App\User\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/admin/booking-types')]
final readonly class BookingTypeController
{
    public function __construct(
        private AdminGuard $guard,
        private BookingTypeRepository $types,
        private Settings $settings,
        private EntityManagerInterface $entityManager,
    ) {
    }

    #[Route(methods: ['GET'])]
    public function list(#[CurrentUser] ?User $user): JsonResponse
    {
        $this->guard->open(AdminPage::BookingTypes, $user);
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
    public function create(Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        $this->guard->open(AdminPage::BookingTypes, $user);
        $details = BookingTypeDetails::fromPayload(Payload::of($request));
        $this->denyTakenLetter($details->letter);
        $type = new BookingType($details);
        $this->entityManager->persist($type);
        $this->entityManager->flush();

        return new JsonResponse(['id' => $type->id()], 201);
    }

    #[Route('/{id}', requirements: ['id' => Requirement::DIGITS], methods: ['PUT'])]
    public function update(int $id, Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        $type = $this->open($id, $user);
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

    #[Route('/{id}', requirements: ['id' => Requirement::DIGITS], methods: ['DELETE'])]
    public function delete(int $id, #[CurrentUser] ?User $user): JsonResponse
    {
        $type = $this->open($id, $user);
        $reason = $this->whyKept($type, $this->types->count()) ?? ($this->types->isUsed($type) ? 'admin_msg_type_suppr_impossible' : null);
        if (null !== $reason) {
            throw new ApiProblem(409, $reason);
        }
        $this->types->remove($type);

        return new JsonResponse(null, 204);
    }

    /** Supprime un type après avoir donné l'autre à ses réservations. */
    #[Route('/{id}/merge', requirements: ['id' => Requirement::DIGITS], methods: ['POST'])]
    public function merge(int $id, Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        $type = $this->open($id, $user);
        $target = $this->open(Payload::of($request)->int('into'), $user);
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

    private function open(int $id, ?User $user): BookingType
    {
        $this->guard->open(AdminPage::BookingTypes, $user);

        return $this->types->find($id) ?? throw new ApiProblem(404, 'invalid_parameters');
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
