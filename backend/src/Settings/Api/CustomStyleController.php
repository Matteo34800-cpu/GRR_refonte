<?php

declare(strict_types=1);

namespace App\Settings\Api;

use App\Settings\CustomStyles;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** L'adresse de ces feuilles change avec leur contenu : les navigateurs peuvent les garder. */
#[Route('/api/styles')]
final readonly class CustomStyleController
{
    private const HEADERS = ['Content-Type' => 'text/css; charset=UTF-8', 'Cache-Control' => 'public, max-age=31536000', 'X-Content-Type-Options' => 'nosniff'];

    #[Route('/colors.css', methods: ['GET'])]
    public function colors(CustomStyles $styles): Response
    {
        return new Response($styles->colorSheet(), headers: self::HEADERS);
    }

    #[Route('/custom.css', methods: ['GET'])]
    public function css(CustomStyles $styles): Response
    {
        return new Response($styles->css(), headers: self::HEADERS);
    }
}
