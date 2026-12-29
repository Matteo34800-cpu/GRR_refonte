<?php

declare(strict_types=1);

namespace App\PublicApi;

use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\Exception\AuthenticationException;

/** Tout ce que l'API v1 fait autrement que l'API interne : elle peut être fermée, et ses erreurs ont leur propre forme. */
final readonly class PublicApiListener
{
    /** Après la recherche de la route (32) et avant le pare-feu (8). */
    private const BEFORE_FIREWALL = 16;
    /** Avant le pare-feu et la mise en forme des erreurs de l'API interne. */
    private const FIRST = 512;

    public function __construct(private Settings $settings, private LoggerInterface $logger)
    {
    }

    #[AsEventListener(priority: self::BEFORE_FIREWALL)]
    public function refuseWhenDisabled(RequestEvent $event): void
    {
        if (self::isConcerned($event->getRequest()) && !$this->settings->bool('api_actif')) {
            throw new PublicApiProblem(503, 'api_disabled', "L'API REST est désactivée sur ce serveur GRR.");
        }
    }

    #[AsEventListener(priority: self::FIRST)]
    public function describeError(ExceptionEvent $event): void
    {
        if (!self::isConcerned($event->getRequest())) {
            return;
        }
        $problem = $this->problem($event->getThrowable());
        $event->setResponse(new JsonResponse(['error' => [
            'code' => $problem->errorCode,
            'message' => $problem->getMessage(),
            ...[] === $problem->details ? [] : ['details' => $problem->details],
        ]], $problem->getStatusCode(), $problem->getHeaders()));
        $event->stopPropagation();
    }

    #[AsEventListener]
    public function addHeaders(ResponseEvent $event): void
    {
        if (self::isConcerned($event->getRequest())) {
            $event->getResponse()->headers->add(['Cache-Control' => 'no-store', 'X-Content-Type-Options' => 'nosniff', 'X-GRR-API-Version' => '1']);
        }
    }

    private function problem(\Throwable $error): PublicApiProblem
    {
        if ($error instanceof PublicApiProblem) {
            return $error;
        }
        if ($error instanceof ApiProblem) {
            return Refusals::of($error);
        }
        if ($error instanceof AccessDeniedException || $error instanceof AuthenticationException) {
            return PublicApiProblem::unauthenticated();
        }
        if ($error instanceof HttpExceptionInterface) {
            /** @var array<string, string> $headers */
            $headers = $error->getHeaders();
            $status = $error->getStatusCode();

            return new PublicApiProblem($status, Refusals::codeOf($status), $error->getMessage() ?: "Erreur HTTP $status.", headers: $headers);
        }
        $this->logger->error('API v1 : {message}', ['message' => $error->getMessage(), 'exception' => $error]);

        return new PublicApiProblem(500, 'internal_error', 'Erreur interne du serveur GRR.');
    }

    private static function isConcerned(Request $request): bool
    {
        return 1 === preg_match('~^/api/v\d+(/|$)~', $request->getPathInfo());
    }
}
