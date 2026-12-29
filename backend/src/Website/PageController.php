<?php

declare(strict_types=1);

namespace App\Website;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

/** Ouvre l'application React à toutes les adresses qui ne sont ni l'API ni un fichier : c'est elle qui choisit la page. */
final readonly class PageController
{
    public function __construct(#[Autowire('%kernel.project_dir%/public/index.html')] private string $file)
    {
    }

    #[Route('/{path}', requirements: ['path' => '(?!(?:api|assets|images|import-examples|libraries|styles)/).*'], methods: ['GET'], priority: -100)]
    public function __invoke(): BinaryFileResponse
    {
        if (!is_file($this->file)) {
            throw new NotFoundHttpException('Le frontend n\'est pas compilé : lancez « npm run build » dans le dossier frontend.');
        }

        // Toujours relu : il nomme les fichiers de la dernière version
        return new BinaryFileResponse($this->file, headers: ['Content-Type' => 'text/html; charset=UTF-8', 'Cache-Control' => 'no-cache']);
    }
}
