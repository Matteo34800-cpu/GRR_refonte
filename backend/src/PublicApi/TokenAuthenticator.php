<?php

declare(strict_types=1);

namespace App\PublicApi;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;

/** Reconnaît la personne par son jeton : « Authorization: Bearer grr_… », ou « X-GRR-Token » chez les hébergeurs qui retirent cet en-tête. */
final class TokenAuthenticator extends AbstractAuthenticator
{
    public const REQUEST_ATTRIBUTE = '_access_token';

    public function __construct(private readonly AccessTokens $tokens)
    {
    }

    public function supports(Request $request): bool
    {
        return '' !== self::bearer($request);
    }

    public function authenticate(Request $request): Passport
    {
        $token = $this->tokens->find(self::bearer($request)) ?? throw new AuthenticationException();
        $request->attributes->set(self::REQUEST_ATTRIBUTE, $token);

        return new SelfValidatingPassport(new UserBadge($token->login));
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        $accessToken = $request->attributes->get(self::REQUEST_ATTRIBUTE);
        if ($accessToken instanceof AccessToken) {
            $this->tokens->touch($accessToken);
        }

        return null;
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): never
    {
        throw Refusals::named($exception->getMessageKey()) ?? PublicApiProblem::unauthenticated('invalid_token', 'Jeton absent, invalide, expiré ou révoqué.');
    }

    private static function bearer(Request $request): string
    {
        // Apache avec PHP-FPM peut renommer l'en-tête après une réécriture d'adresse
        $header = $request->headers->get('Authorization') ?? $request->server->getString('REDIRECT_HTTP_AUTHORIZATION');

        return preg_match('/^Bearer\s+(\S+)$/i', trim($header), $match) ? $match[1] : (string) $request->headers->get('X-GRR-Token');
    }
}
