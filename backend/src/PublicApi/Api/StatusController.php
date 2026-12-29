<?php

declare(strict_types=1);

namespace App\PublicApi\Api;

use App\ApiDocumentation\Answer;
use App\PublicApi\AccessToken;
use App\PublicApi\TokenAuthenticator;
use App\PublicApi\View\PersonView;
use App\Settings\Settings;
use App\User\User;
use Nelmio\ApiDocBundle\Attribute\Security;
use OpenApi\Attributes as OA;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[OA\Tag('Connexion')]
#[OA\Response(response: 'default', ref: '#/components/responses/Refusal')]
#[Route('/api/v1', methods: ['GET'], stateless: true)]
final readonly class StatusController
{
    public function __construct(private Settings $settings)
    {
    }

    /** Vérifie que GRR répond et que l'API est active, sans jeton. */
    #[Security(name: null)]
    #[Answer('Status', 'GRR répond')]
    #[Route('/status')]
    public function status(ClockInterface $clock): JsonResponse
    {
        $timezone = $this->settings->timezone();

        return new JsonResponse(['data' => [
            'api_version' => 1,
            'server_time' => $clock->now()->setTimezone($timezone)->format(\DATE_ATOM),
            'timezone' => $timezone->getName(),
            'multisite' => $this->settings->bool('module_multisite'),
        ]]);
    }

    /** Personne connectée et fin du jeton. */
    #[Answer('CurrentPerson', 'Personne connectée')]
    #[Route('/me')]
    public function me(Request $request, #[CurrentUser] User $user, PersonView $people): JsonResponse
    {
        $token = $request->attributes->get(TokenAuthenticator::REQUEST_ATTRIBUTE);
        $expiresAt = $token instanceof AccessToken ? (new \DateTimeImmutable('@'.$token->expiresAt))->setTimezone($this->settings->timezone())->format(\DATE_ATOM) : null;

        return new JsonResponse(['data' => [...$people->describe($user), 'token_expires_at' => $expiresAt]]);
    }
}
