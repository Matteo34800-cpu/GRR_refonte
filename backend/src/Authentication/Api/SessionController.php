<?php

declare(strict_types=1);

namespace App\Authentication\Api;

use App\User\User;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** La connexion et la déconnexion elles-mêmes sont traitées par le pare-feu (config/packages/security.yaml). */
final readonly class SessionController
{
    #[Route('/api/me', methods: ['GET'])]
    public function me(#[CurrentUser] ?User $user, CurrentUserView $view): JsonResponse
    {
        return new JsonResponse($view->of($user));
    }

    /** Ouvre une session. Le pare-feu répond avant d'arriver ici. */
    #[OA\RequestBody(required: true, content: new OA\JsonContent(required: ['login', 'password'], properties: [
        new OA\Property(property: 'login', type: 'string'),
        new OA\Property(property: 'password', type: 'string', format: 'password'),
    ], type: 'object'))]
    #[Route('/api/login', name: 'api_login', methods: ['POST'])]
    public function login(): JsonResponse
    {
        return new JsonResponse(['error' => 'La connexion attend du JSON.'], 415);
    }

    #[Route('/api/logout', name: 'api_logout', methods: ['POST'])]
    public function logout(): never
    {
        throw new \LogicException('Cette route est traitée par le pare-feu.');
    }
}
