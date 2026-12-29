<?php

declare(strict_types=1);

namespace App\ExternalLogin\Api;

use App\Administration\AdminPage;
use App\ExternalLogin\StatusMapping;
use App\ExternalLogin\StatusMappings;
use App\Shared\Api\ApiProblem;
use App\User\User;
use App\User\UserStatus;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/admin/status-mappings')]
#[IsGranted(AdminPage::StatusMapping->value)]
final readonly class StatusMappingController
{
    public function __construct(private StatusMappings $mappings)
    {
    }

    #[Route(methods: ['GET'])]
    public function list(#[CurrentUser] User $user): JsonResponse
    {
        return new JsonResponse(['mappings' => $this->mappings->all(), 'statuses' => array_map(static fn (UserStatus $status): string => $status->value, $user->givableStatuses())]);
    }

    #[Route(methods: ['POST'])]
    public function add(#[MapRequestPayload] StatusMapping $mapping, #[CurrentUser] User $user): JsonResponse
    {
        self::denyUnlessGivable($mapping->status, $user);
        $this->mappings->add($mapping);

        return new JsonResponse(null, 204);
    }

    #[Route('/{id<\d+>}', methods: ['PUT'])]
    public function change(int $id, #[MapRequestPayload] StatusChoice $chosen, #[CurrentUser] User $user): JsonResponse
    {
        $this->denyUnlessEditable($id, $user);
        self::denyUnlessGivable($chosen->status, $user);
        $this->mappings->change($id, $chosen->status);

        return new JsonResponse(null, 204);
    }

    #[Route('/{id<\d+>}', methods: ['DELETE'])]
    public function remove(int $id, #[CurrentUser] User $user): JsonResponse
    {
        $this->denyUnlessEditable($id, $user);
        $this->mappings->remove($id);

        return new JsonResponse(null, 204);
    }

    /** Une correspondance qui donne un statut protégé n'appartient qu'à ceux qui peuvent le donner. */
    private function denyUnlessEditable(int $id, User $user): void
    {
        $status = $this->mappings->current($id);
        if (null !== $status && !$user->canGive($status)) {
            throw new ApiProblem(403, 'norights');
        }
    }

    private static function denyUnlessGivable(UserStatus $status, User $user): void
    {
        if (!$user->canGive($status)) {
            throw new ApiProblem(422, 'champs_non_remplis');
        }
    }
}
