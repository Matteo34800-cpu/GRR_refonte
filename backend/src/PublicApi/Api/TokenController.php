<?php

declare(strict_types=1);

namespace App\PublicApi\Api;

use App\ApiDocumentation\Answer;
use App\Authentication\LoginRestrictions;
use App\Authentication\SessionLog;
use App\Authentication\TwoFactor\CodeRequests;
use App\PublicApi\AccessToken;
use App\PublicApi\AccessTokens;
use App\PublicApi\FailedLogins;
use App\PublicApi\Input;
use App\PublicApi\PasswordAuthenticator;
use App\PublicApi\PublicApiProblem;
use App\PublicApi\Refusals;
use App\PublicApi\TokenAuthenticator;
use App\PublicApi\View\PersonView;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\User\User;
use Nelmio\ApiDocBundle\Attribute\Security;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Donne et annule les jetons d'accès. */
#[OA\Tag('Connexion')]
#[OA\Response(response: 'default', ref: '#/components/responses/Refusal')]
#[Route('/api/v1/auth', stateless: true)]
final readonly class TokenController
{
    public function __construct(
        private AccessTokens $tokens,
        private FailedLogins $failures,
        private SessionLog $log,
        private PersonView $people,
        private Settings $settings,
    ) {
    }

    /**
     * Donne un jeton contre un identifiant et un mot de passe.
     *
     * Un refus « two_factor_required » contient « details.challenge », à renvoyer avec le code reçu par mail.
     *
     * @see PasswordAuthenticator vérifie le mot de passe avant d'arriver ici
     */
    #[Security(name: null)]
    #[OA\RequestBody(ref: '#/components/requestBodies/Credentials')]
    #[Answer('Token', 'Jeton créé', status: 201)]
    #[Route('/token', name: PasswordAuthenticator::ROUTE, methods: ['POST'])]
    public function create(Request $request, #[CurrentUser] User $user): JsonResponse
    {
        return $this->issue($user, $request);
    }

    /** Deuxième étape quand la double authentification est demandée : « challenge » reçu à la première, et « code » reçu par mail. */
    #[Security(name: null)]
    #[OA\RequestBody(ref: '#/components/requestBodies/TwoFactorCode')]
    #[Answer('Token', 'Jeton créé', status: 201)]
    #[Route('/token/verify', methods: ['POST'])]
    public function verify(Request $request, CodeRequests $codes, LoginRestrictions $restrictions): JsonResponse
    {
        $ip = (string) $request->getClientIp();
        $this->failures->refuseTooMany($ip);
        [$challenge, $code] = Input::required(Input::body($request), 'Demande et code requis.', 'challenge', 'code');
        try {
            $user = $codes->verify($challenge, $code, $ip);
            $restrictions->checkLogin($user, $ip);
        } catch (ApiProblem $problem) {
            $refusal = Refusals::of($problem);
            if (401 === $refusal->getStatusCode()) {
                $this->failures->record($ip);
            }
            throw $refusal;
        } catch (CustomUserMessageAccountStatusException $exception) {
            // L'heure limite a pu passer depuis la saisie du mot de passe
            throw Refusals::named($exception->getMessageKey()) ?? PublicApiProblem::unauthenticated();
        }

        return $this->issue($user, $request);
    }

    /** Annule le jeton utilisé. */
    #[OA\Response(response: 204, description: 'Jeton annulé')]
    #[Route('/token', methods: ['DELETE'])]
    public function revoke(Request $request): Response
    {
        $token = $request->attributes->get(TokenAuthenticator::REQUEST_ATTRIBUTE);
        if ($token instanceof AccessToken) {
            $this->tokens->revoke($token->id);
        }

        return new Response(status: 204);
    }

    /** Annule tous les jetons de la personne. */
    #[Answer('RevokedTokens', 'Jetons annulés')]
    #[Route('/tokens', methods: ['DELETE'])]
    public function revokeAll(#[CurrentUser] User $user): JsonResponse
    {
        return new JsonResponse(['data' => ['revoked' => $this->tokens->revokeAllOf($user)]]);
    }

    private function issue(User $user, Request $request): JsonResponse
    {
        if ($user->mustChangePassword()) {
            throw Refusals::of(new ApiProblem(403, 'user_change_pwd_obligatoire'));
        }
        $ip = (string) $request->getClientIp();
        $this->failures->forget($ip);
        $this->log->recordApiLogin($user, $request);
        $device = trim(Input::text(Input::body($request), 'device_name')) ?: $request->headers->get('User-Agent') ?? 'API';
        ['token' => $token, 'expiresAt' => $expiresAt] = $this->tokens->issue($user, $device, $ip);

        return new JsonResponse(['data' => [
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_at' => (new \DateTimeImmutable('@'.$expiresAt))->setTimezone($this->settings->timezone())->format(\DATE_ATOM),
            'user' => $this->people->describe($user),
        ]], 201);
    }
}
