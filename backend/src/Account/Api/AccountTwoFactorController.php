<?php

declare(strict_types=1);

namespace App\Account\Api;

use App\Authentication\TwoFactor\CodeRequests;
use App\Authentication\TwoFactor\ReceivedCode;
use App\Authentication\TwoFactor\TrustedDevices;
use App\Authentication\TwoFactor\TwoFactor;
use App\Authentication\TwoFactor\TwoFactorMode;
use App\Shared\Api\ApiProblem;
use App\User\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Chacun active la double authentification après avoir prouvé qu'il reçoit bien les codes. */
#[Route('/api/account/two-factor')]
#[IsGranted('IS_AUTHENTICATED')]
final readonly class AccountTwoFactorController
{
    private const SESSION_KEY = 'two_factor_activation';

    public function __construct(
        private TwoFactor $twoFactor,
        private CodeRequests $codes,
        private TrustedDevices $devices,
        private EntityManagerInterface $entityManager,
    ) {
    }

    #[Route(methods: ['GET'])]
    public function show(#[CurrentUser] User $user): JsonResponse
    {
        $user = $this->allowed($user);

        return new JsonResponse([
            'isActive' => $this->twoFactor->isActiveFor($user),
            'isMandatory' => $this->twoFactor->isMandatoryFor($user),
            'isChosen' => '' !== $user->twoFactorMethod(),
            'canReceiveCode' => $this->twoFactor->canSendCodeTo($user),
            'email' => CodeRequests::mask($user->email()),
            'codeLength' => CodeRequests::CODE_LENGTH,
            'validityMinutes' => CodeRequests::VALIDITY_MINUTES,
            'trustDays' => $this->devices->trustDays(),
            'devices' => $this->devices->of($user),
        ]);
    }

    #[Route('/code', methods: ['POST'])]
    public function sendCode(Request $request, #[CurrentUser] User $user): JsonResponse
    {
        $request->getSession()->set(self::SESSION_KEY, $this->codes->start($this->allowed($user)));

        return new JsonResponse(null, 204);
    }

    #[Route(methods: ['POST'])]
    public function activate(#[MapRequestPayload] ReceivedCode $received, Request $request, #[CurrentUser] User $user): JsonResponse
    {
        $user = $this->allowed($user);
        $key = $request->getSession()->get(self::SESSION_KEY);
        if ($user !== $this->codes->verify(\is_string($key) ? $key : '', $received->code, (string) $request->getClientIp())) {
            throw new ApiProblem(410, 'double_auth_expire');
        }
        $request->getSession()->remove(self::SESSION_KEY);
        $user->chooseTwoFactorMethod(TwoFactor::MAIL);
        $this->entityManager->flush();

        return new JsonResponse(null, 204);
    }

    #[Route(methods: ['DELETE'])]
    public function deactivate(#[CurrentUser] User $user): JsonResponse
    {
        $user = $this->allowed($user);
        if ($this->twoFactor->isMandatoryFor($user)) {
            throw new ApiProblem(403, 'double_auth_obligatoire');
        }
        $user->chooseTwoFactorMethod('');
        $this->entityManager->flush();
        $this->devices->forget($user);

        return new JsonResponse(null, 204);
    }

    #[Route('/devices', methods: ['DELETE'])]
    public function forgetDevices(#[CurrentUser] User $user): JsonResponse
    {
        $this->devices->forget($this->allowed($user));

        return new JsonResponse(null, 204);
    }

    private function allowed(User $user): User
    {
        if (TwoFactorMode::Off === $this->twoFactor->mode()) {
            throw new ApiProblem(403, 'norights');
        }

        return $user;
    }
}
