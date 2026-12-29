<?php

declare(strict_types=1);

namespace App\ExternalLogin\Api;

use App\Administration\AdminPage;
use App\ExternalLogin\StatusMappings;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;
use App\User\User;
use App\User\UserStatus;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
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
    public function add(Request $request, #[CurrentUser] User $user): JsonResponse
    {
        $payload = Payload::of($request);
        $this->mappings->add($payload->string('code'), $payload->string('label'), self::status($payload, $user));

        return new JsonResponse(null, 204);
    }

    #[Route('/{id<\d+>}', methods: ['PUT'])]
    public function change(int $id, Request $request, #[CurrentUser] User $user): JsonResponse
    {
        $this->denyUnlessEditable($id, $user);
        $this->mappings->change($id, self::status(Payload::of($request), $user));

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

    private static function status(Payload $payload, User $user): UserStatus
    {
        $status = UserStatus::tryFrom($payload->string('status'));

        return null !== $status && $user->canGive($status) ? $status : throw new ApiProblem(422, 'champs_non_remplis');
    }
}
