<?php

declare(strict_types=1);

namespace App\Shared\Captcha;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final readonly class CaptchaController
{
    #[Route('/api/captcha', methods: ['GET'])]
    public function __invoke(Captcha $captcha): Response
    {
        return new Response($captcha->draw(), headers: ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'no-store']);
    }
}
