<?php

declare(strict_types=1);

namespace App\PublicApi;

use App\Authentication\TwoFactor\CodeRequests;
use App\Authentication\TwoFactor\TwoFactor;
use App\Authentication\TwoFactor\TwoFactorRequired;
use App\Shared\Api\ApiProblem;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\PasswordUpgradeBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\PasswordCredentials;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;

/** Vérifie l'identifiant et le mot de passe avant de donner un jeton, avec les mêmes règles que la page de connexion. */
final class PasswordAuthenticator extends AbstractAuthenticator
{
    public const ROUTE = 'api_v1_token';

    public function __construct(private readonly FailedLogins $failures, private readonly CodeRequests $codes)
    {
    }

    public function supports(Request $request): bool
    {
        return self::ROUTE === $request->attributes->get('_route');
    }

    public function authenticate(Request $request): Passport
    {
        $this->failures->refuseTooMany((string) $request->getClientIp());
        $body = Input::body($request);
        $body['login'] = trim(Input::text($body, 'login'));
        [$login, $password] = Input::required($body, 'Identifiant et mot de passe requis.', 'login', 'password');

        return new Passport(new UserBadge($login), new PasswordCredentials($password), [new PasswordUpgradeBadge($password)]);
    }

    /** Le contrôleur donne le jeton. */
    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        return null;
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): never
    {
        if ($exception instanceof TwoFactorRequired) {
            throw $this->askForCode($exception);
        }
        $refusal = Refusals::named($exception->getMessageKey());
        if (null === $refusal) {
            $this->failures->record((string) $request->getClientIp());
        }

        throw $refusal ?? PublicApiProblem::unauthenticated('invalid_credentials', 'Identifiant ou mot de passe incorrect.');
    }

    private function askForCode(TwoFactorRequired $required): PublicApiProblem
    {
        try {
            $challenge = $this->codes->start($required->account);
        } catch (ApiProblem $problem) {
            return Refusals::of($problem);
        }

        return new PublicApiProblem(403, 'two_factor_required', 'Code de double authentification requis.', [
            'challenge' => $challenge,
            'method' => TwoFactor::MAIL,
            'expires_in' => CodeRequests::VALIDITY_MINUTES * 60,
        ]);
    }
}
