<?php

declare(strict_types=1);

namespace App\Mail\Api;

use App\Mail\Unsubscription;
use App\Shared\Api\ApiProblem;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

/** Ouvrir le lien reçu ne désinscrit pas : les antivirus ouvrent les liens des mails. Il faut confirmer. */
#[Route('/api/mail-unsubscription')]
final readonly class UnsubscriptionController
{
    public function __construct(private Unsubscription $unsubscription)
    {
    }

    #[Route(methods: ['GET'])]
    public function show(Request $request): JsonResponse
    {
        return new JsonResponse(['email' => $this->emailOf($request->query->getString('token'))]);
    }

    #[Route(methods: ['POST'])]
    public function confirm(#[MapRequestPayload] UnsubscriptionLink $link): JsonResponse
    {
        $this->unsubscription->unsubscribe($this->emailOf($link->token));

        return new JsonResponse(null, 204);
    }

    private function emailOf(string $token): string
    {
        return $this->unsubscription->emailOf($token) ?? throw new ApiProblem(422, 'desinscription_lien_invalide');
    }
}
