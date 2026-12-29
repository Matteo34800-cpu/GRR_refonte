<?php

declare(strict_types=1);

namespace App\ExternalLogin\Api;

use App\Account\Accounts;
use App\Administration\AdminGuard;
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

#[Route('/api/admin/status-mappings')]
final readonly class StatusMappingController
{
    public function __construct(private AdminGuard $guard, private StatusMappings $mappings)
    {
    }

    #[Route(methods: ['GET'])]
    public function list(#[CurrentUser] User $user): JsonResponse
    {
        $this->guard->open(AdminPage::StatusMapping, $user);

        return new JsonResponse(['mappings' => $this->mappings->all(), 'statuses' => array_map(static fn (UserStatus $status): string => $status->value, self::allowed($user))]);
    }

    #[Route(methods: ['POST'])]
    public function add(Request $request, #[CurrentUser] User $user): JsonResponse
    {
        $this->guard->open(AdminPage::StatusMapping, $user);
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
        $this->guard->open(AdminPage::StatusMapping, $user);
        $status = $this->mappings->current($id);
        if (null !== $status && !\in_array($status, self::allowed($user), true)) {
            throw new ApiProblem(403, 'norights');
        }
    }

    private static function status(Payload $payload, User $user): UserStatus
    {
        $status = UserStatus::tryFrom($payload->string('status'));

        return null !== $status && \in_array($status, self::allowed($user), true) ? $status : throw new ApiProblem(422, 'champs_non_remplis');
    }

    /** @return list<UserStatus> */
    private static function allowed(User $user): array
    {
        return Accounts::statusesGivenBy($user);
    }
}
