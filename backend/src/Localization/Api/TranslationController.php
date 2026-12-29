<?php

declare(strict_types=1);

namespace App\Localization\Api;

use App\Localization\Locales;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Translation\TranslatorBagInterface;

final readonly class TranslationController
{
    public function __construct(private TranslatorBagInterface $translator)
    {
    }

    /** Textes d'une langue, complétés par le français quand il manque une traduction. */
    #[Route('/api/translations/{locale}', methods: ['GET'])]
    public function __invoke(string $locale, Request $request): JsonResponse
    {
        if (!Locales::exists($locale)) {
            throw new NotFoundHttpException('Langue inconnue.');
        }

        $response = new JsonResponse([
            ...$this->translator->getCatalogue(Locales::DEFAULT)->all('messages'),
            ...$this->translator->getCatalogue($locale)->all('messages'),
        ]);
        $response->setEtag(hash('xxh128', (string) $response->getContent()));
        $response->isNotModified($request);

        return $response;
    }
}
