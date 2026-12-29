<?php

declare(strict_types=1);

namespace App\Authentication\Api;

use App\Authentication\TwoFactor\CodeRequests;
use App\Authentication\TwoFactor\TwoFactorRequired;
use App\Shared\Api\ApiProblem;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Http\Authentication\AuthenticationFailureHandlerInterface;

/** Renvoie la raison du refus sous forme de clé de traduction, avec ses paramètres, ou demande le code envoyé par mail. */
final readonly class LoginFailureHandler implements AuthenticationFailureHandlerInterface
{
    public function __construct(private CodeRequests $codes)
    {
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): JsonResponse
    {
        if ($exception instanceof TwoFactorRequired) {
            return $this->askForCode($request, $exception);
        }

        return self::refusal($exception instanceof BadCredentialsException ? 'wrong_pwd' : $exception->getMessageKey(), $exception->getMessageData());
    }

    private function askForCode(Request $request, TwoFactorRequired $required): JsonResponse
    {
        try {
            $request->getSession()->set(TwoFactorController::SESSION_KEY, $this->codes->start($required->account));
        } catch (ApiProblem $problem) {
            return self::refusal($problem->getMessage(), $problem->params);
        }

        return new JsonResponse(['needsCode' => true], 202);
    }

    /** @param array<array-key, mixed> $params */
    private static function refusal(string $error, array $params): JsonResponse
    {
        return new JsonResponse(['error' => $error, 'params' => (object) $params], 401);
    }
}
