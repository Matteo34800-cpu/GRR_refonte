<?php

declare(strict_types=1);

namespace App\Account\Api;

use App\Account\AccountRequest;
use App\Account\AccountRequests;
use App\Authentication\PasswordPolicy;
use App\Localization\Locales;
use App\Shared\Api\ApiProblem;
use App\Shared\Captcha\Captcha;
use App\User\User;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;

/** Formulaire public de demande de création de compte. */
#[Route('/api/account-request-form')]
final readonly class AccountRequestController
{
    public function __construct(private AccountRequests $requests, private PasswordPolicy $policy)
    {
    }

    #[Route(methods: ['GET'])]
    public function show(): JsonResponse
    {
        $this->denyUnlessOpen();

        return new JsonResponse(['needsCaptcha' => $this->requests->needsCaptcha(), 'passwordRules' => $this->policy->rules()]);
    }

    #[Route(methods: ['POST'])]
    public function submit(#[MapRequestPayload] AccountRequestForm $form, Captcha $captcha, PasswordHasherFactoryInterface $hashers, Locales $locales, ClockInterface $clock): JsonResponse
    {
        $this->denyUnlessOpen();
        if ($this->requests->needsCaptcha() && !$captcha->isSolvedBy($form->captcha)) {
            throw new ApiProblem(422, 'captcha_incorrect');
        }
        $this->requests->submit(new AccountRequest(
            $form->lastName,
            $form->firstName,
            $form->email,
            $form->phone,
            $form->comment,
            $hashers->getPasswordHasher(User::class)->hash($form->password),
            $clock->now(),
        ), $locales->orDefault($form->locale));

        return new JsonResponse(null, 204);
    }

    private function denyUnlessOpen(): void
    {
        if (!$this->requests->areOpen()) {
            throw new ApiProblem(403, 'Erreur : Fonction non active');
        }
    }
}
