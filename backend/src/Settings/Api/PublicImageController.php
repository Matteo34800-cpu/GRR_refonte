<?php

declare(strict_types=1);

namespace App\Settings\Api;

use App\Settings\PublicImage;
use App\Settings\PublicImages;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

final readonly class PublicImageController
{
    #[Route('/api/images/{image}', methods: ['GET'])]
    public function __invoke(PublicImage $image, PublicImages $images): BinaryFileResponse
    {
        $response = new BinaryFileResponse($images->path($image) ?? throw new NotFoundHttpException('Aucune image choisie.'));
        // Une image SVG ne doit pas pouvoir exécuter de script si on l'ouvre directement
        $response->headers->set('Content-Security-Policy', "default-src 'none'; style-src 'unsafe-inline'");

        return $response;
    }
}
