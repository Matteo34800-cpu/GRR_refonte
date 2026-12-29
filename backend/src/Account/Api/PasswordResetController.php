<?php

declare(strict_types=1);

namespace App\Account\Api;

use App\Account\PasswordReset;
use App\Authentication\PasswordPolicy;
use App\Localization\Locales;
use App\Shared\Api\ApiProblem;
use App\Shared\Captcha\Captcha;
use App\User\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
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
    public function request(#[MapRequestPayload] ResetRequest $request, Captcha $captcha, Locales $locales): JsonResponse
    {
        $this->denyUnlessEnabled();
        if ($this->reset->needsCaptcha() && !$captcha->isSolvedBy($request->captcha)) {
            throw new ApiProblem(422, 'captcha_incorrect');
        }
        $this->reset->sendLink($request->loginOrEmail, $locales->orDefault($request->locale));

        return new JsonResponse(null, 204);
    }

    /** Le jeton n'est pas dans l'adresse, que les serveurs gardent dans leurs journaux. */
    #[Route('/account', methods: ['POST'])]
    public function account(#[MapRequestPayload] ResetToken $link): JsonResponse
    {
        return new JsonResponse(['login' => $this->userOf($link)->getUserIdentifier()]);
    }

    #[Route('/password', methods: ['POST'])]
    public function changePassword(#[MapRequestPayload] ResetToken $link, #[MapRequestPayload] ResetPassword $chosen): JsonResponse
    {
        $this->reset->changePassword($this->userOf($link), $chosen->password);

        return new JsonResponse(null, 204);
    }

    private function denyUnlessEnabled(): void
    {
        if (!$this->reset->isEnabled()) {
            throw new ApiProblem(403, 'reinit_mdp_inactif');
        }
    }

    private function userOf(ResetToken $link): User
    {
        $this->denyUnlessEnabled();

        return $this->reset->userOf($link->token) ?? throw new ApiProblem(404, 'reinit_mdp_lien_invalide');
    }
}
