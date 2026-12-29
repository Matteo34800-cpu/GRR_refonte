<?php

declare(strict_types=1);

namespace App\Authentication\Api;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Http\Authentication\AuthenticationFailureHandlerInterface;

/** Renvoie la raison du refus sous forme de clé de traduction, avec ses paramètres. */
final readonly class LoginFailureHandler implements AuthenticationFailureHandlerInterface
{
    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): JsonResponse
    {
        return new JsonResponse([
            'error' => $exception instanceof BadCredentialsException ? 'wrong_pwd' : $exception->getMessageKey(),
            'params' => (object) $exception->getMessageData(),
        ], 401);
    }
}
