<?php

declare(strict_types=1);

namespace App\Shared\Api;

use Doctrine\DBAL\Exception\ConnectionException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Exception\ValidationFailedException;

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
        } elseif ($exception instanceof HttpExceptionInterface && $exception->getPrevious() instanceof ValidationFailedException) {
            $event->setResponse(self::refusedPayload($exception->getPrevious()->getViolations()));
        } elseif ($exception instanceof HttpExceptionInterface && $exception->getPrevious() instanceof AccessDeniedException) {
            $event->setResponse(new JsonResponse(['error' => 'norights', 'params' => (object) []], $exception->getStatusCode()));
        } elseif ($exception instanceof NotFoundHttpException) {
            // Le message de Symfony nomme la classe ou l'adresse cherchée
            $event->setResponse(new JsonResponse(['error' => 'invalid_parameters', 'params' => (object) []], 404));
        } elseif ($exception instanceof HttpExceptionInterface && \in_array($exception->getStatusCode(), [400, 415, 422], true)) {
            // Demande illisible, vide ou d'un autre format. PHP vide aussi un envoi de fichier plus gros que ce qu'il accepte
            $isFileMissing = 'form' === $event->getRequest()->getContentTypeFormat() && 0 === $event->getRequest()->files->count();
            $event->setResponse(new JsonResponse(['error' => $isFileMissing ? 'Erreur, aucun fichier transmis' : 'invalid_parameters', 'params' => (object) []], $exception->getStatusCode()));
        } elseif ($exception instanceof HttpExceptionInterface) {
            $event->setResponse(new JsonResponse(['error' => $exception->getMessage()], $exception->getStatusCode(), $exception->getHeaders()));
        } elseif ($exception instanceof ConnectionException) {
            $event->setResponse(new JsonResponse(['error' => 'database_unreachable'], 503));
        } elseif (!$this->debug) {
            $event->setResponse(new JsonResponse(['error' => 'Erreur interne.'], 500));
        }
    }

    /** Donnée du mauvais type, ou qui ne respecte pas une contrainte : le message de la contrainte est une clé de traduction. */
    private static function refusedPayload(ConstraintViolationListInterface $violations): JsonResponse
    {
        foreach ($violations as $violation) {
            if (null === $violation->getConstraint()) {
                return new JsonResponse(['error' => 'invalid_parameters', 'params' => (object) []], 400);
            }
        }

        return new JsonResponse(['error' => $violations->get(0)->getMessage(), 'params' => (object) []], 422);
    }
}
