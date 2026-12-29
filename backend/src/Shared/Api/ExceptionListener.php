<?php

declare(strict_types=1);

namespace App\Shared\Api;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/** Toutes les erreurs de l'API ont la même forme : {"error": "…", "params": {…}, "details": {…}}, avec des paramètres et des détails facultatifs. */
#[AsEventListener]
final readonly class ExceptionListener
{
    public function __construct(#[Autowire('%kernel.debug%')] private bool $debug)
    {
    }

    public function __invoke(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();
        if (!str_starts_with($event->getRequest()->getPathInfo(), '/api/')) {
            return;
        }
        if ($exception instanceof ApiProblem) {
            $event->setResponse(new JsonResponse([
                'error' => $exception->getMessage(),
                'params' => (object) $exception->params,
                ...null !== $exception->details ? ['details' => $exception->details] : [],
            ], $exception->getStatusCode()));
        } elseif ($exception instanceof HttpExceptionInterface) {
            $event->setResponse(new JsonResponse(['error' => $exception->getMessage()], $exception->getStatusCode(), $exception->getHeaders()));
        } elseif (!$this->debug) {
            $event->setResponse(new JsonResponse(['error' => 'Erreur interne.'], 500));
        }
    }
}
