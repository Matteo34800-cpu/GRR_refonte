<?php

declare(strict_types=1);

namespace App\Authentication\Api;

use App\Authentication\TwoFactor\CodeRequests;
use App\Authentication\TwoFactor\ReceivedCode;
use App\Authentication\TwoFactor\TrustedDevices;
use App\Shared\Api\ApiProblem;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;

/** Fin d'une connexion en deux étapes : la session ne contient encore que la demande de code, pas l'identité. */
#[Route('/api/login/code')]
final readonly class TwoFactorController
{
    public const SESSION_KEY = 'two_factor_login';

    public function __construct(private CodeRequests $codes)
    {
    }

    #[Route(methods: ['GET'])]
    public function show(Request $request, TrustedDevices $devices): JsonResponse
    {
        $user = $this->codes->userOf(self::requestKey($request)) ?? throw new ApiProblem(410, 'double_auth_expire');

        return new JsonResponse([
            'email' => CodeRequests::mask($user->email()),
            'codeLength' => CodeRequests::CODE_LENGTH,
            'validityMinutes' => CodeRequests::VALIDITY_MINUTES,
            'trustDays' => $devices->trustDays(),
        ]);
    }

    #[Route('/resend', methods: ['POST'])]
    public function resend(Request $request): JsonResponse
    {
        $this->codes->resend(self::requestKey($request));

        return new JsonResponse(null, 204);
    }

    #[Route(methods: ['POST'])]
    public function verify(#[MapRequestPayload] ReceivedCode $received, Request $request, Security $security, TrustedDevices $devices): Response
    {
        $user = $this->codes->verify(self::requestKey($request), $received->code, (string) $request->getClientIp());
        $request->getSession()->remove(self::SESSION_KEY);
        try {
            $response = $security->login($user, 'json_login', 'main') ?? new JsonResponse(null, 204);
        } catch (CustomUserMessageAccountStatusException $refusal) {
            // L'heure limite a pu passer depuis la saisie du mot de passe
            throw new ApiProblem(403, $refusal->getMessageKey());
        }
        $cookie = $received->trustDevice ? $devices->trust($user, $request) : null;
        if (null !== $cookie) {
            $response->headers->setCookie($cookie);
        }

        return $response;
    }

    private static function requestKey(Request $request): string
    {
        $key = $request->getSession()->get(self::SESSION_KEY);

        return \is_string($key) ? $key : throw new ApiProblem(410, 'double_auth_expire');
    }
}
