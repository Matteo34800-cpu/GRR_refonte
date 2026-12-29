<?php

declare(strict_types=1);

namespace App\Account\Api;

use App\Account\AccountRequest;
use App\Account\AccountRequests;
use App\Authentication\PasswordPolicy;
use App\Localization\Locales;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;
use App\Shared\Captcha\Captcha;
use App\User\User;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;

/** Formulaire public de demande de création de compte. */
#[Route('/api/account-request-form')]
final readonly class AccountRequestController
{
    private const MAX_EMAIL_LENGTH = 100;
    private const PHONE = '/^[0-9 +().\-]{6,14}$/';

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
    public function submit(Request $request, Captcha $captcha, PasswordHasherFactoryInterface $hashers, Locales $locales, ClockInterface $clock): JsonResponse
    {
        $this->denyUnlessOpen();
        $payload = Payload::of($request);
        if ($this->requests->needsCaptcha() && !$captcha->isSolvedBy($payload->string('captcha'))) {
            throw new ApiProblem(422, 'captcha_incorrect');
        }
        $email = trim($payload->string('email'));
        if (false === filter_var($email, \FILTER_VALIDATE_EMAIL) || \strlen($email) > self::MAX_EMAIL_LENGTH) {
            throw new ApiProblem(422, 'admin_import_err_email');
        }
        $phone = trim($payload->string('phone'));
        if ('' !== $phone && 1 !== preg_match(self::PHONE, $phone)) {
            throw new ApiProblem(422, 'Numéro de téléphone invalide');
        }
        $password = $payload->string('password');
        $this->policy->check($password);
        $this->requests->submit(new AccountRequest(
            self::required($payload, 'lastName'),
            self::required($payload, 'firstName'),
            $email,
            $phone,
            $payload->string('comment'),
            $hashers->getPasswordHasher(User::class)->hash($password),
            $clock->now(),
        ), $locales->orDefault($payload->string('locale')));

        return new JsonResponse(null, 204);
    }

    private function denyUnlessOpen(): void
    {
        if (!$this->requests->areOpen()) {
            throw new ApiProblem(403, 'Erreur : Fonction non active');
        }
    }

    private static function required(Payload $payload, string $key): string
    {
        return trim($payload->string($key)) ?: throw new ApiProblem(422, 'champ_obligatoire');
    }
}
