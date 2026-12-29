<?php

declare(strict_types=1);

namespace App\Account\Api;

use App\Account\PasswordReset;
use App\Authentication\PasswordPolicy;
use App\Localization\Locales;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;
use App\Shared\Captcha\Captcha;
use App\User\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/** Mot de passe oublié : demande du lien, puis choix du nouveau mot de passe avec le jeton qu'il contient. */
#[Route('/api/password-reset')]
final readonly class PasswordResetController
{
    public function __construct(private PasswordReset $reset, private PasswordPolicy $policy)
    {
    }

    #[Route(methods: ['GET'])]
    public function show(): JsonResponse
    {
        $this->denyUnlessEnabled();

        return new JsonResponse([
            'findsByEmail' => $this->reset->findsByEmail(),
            'needsCaptcha' => $this->reset->needsCaptcha(),
            'validityMinutes' => $this->reset->validityMinutes(),
            'passwordRules' => $this->policy->rules(),
        ]);
    }

    #[Route(methods: ['POST'])]
    public function request(Request $request, Captcha $captcha, Locales $locales): JsonResponse
    {
        $this->denyUnlessEnabled();
        $payload = Payload::of($request);
        if ($this->reset->needsCaptcha() && !$captcha->isSolvedBy($payload->string('captcha'))) {
            throw new ApiProblem(422, 'captcha_incorrect');
        }
        $this->reset->sendLink($payload->string('loginOrEmail'), $locales->orDefault($payload->string('locale')));

        return new JsonResponse(null, 204);
    }

    /** Le jeton n'est pas dans l'adresse, que les serveurs gardent dans leurs journaux. */
    #[Route('/account', methods: ['POST'])]
    public function account(Request $request): JsonResponse
    {
        return new JsonResponse(['login' => $this->userOf(Payload::of($request))->getUserIdentifier()]);
    }

    #[Route('/password', methods: ['POST'])]
    public function changePassword(Request $request): JsonResponse
    {
        $payload = Payload::of($request);
        $user = $this->userOf($payload);
        $password = $payload->string('password');
        $this->policy->check($password);
        $this->reset->changePassword($user, $password);

        return new JsonResponse(null, 204);
    }

    private function denyUnlessEnabled(): void
    {
        if (!$this->reset->isEnabled()) {
            throw new ApiProblem(403, 'reinit_mdp_inactif');
        }
    }

    private function userOf(Payload $payload): User
    {
        $this->denyUnlessEnabled();

        return $this->reset->userOf($payload->string('token')) ?? throw new ApiProblem(404, 'reinit_mdp_lien_invalide');
    }
}
