<?php

declare(strict_types=1);

namespace App\Content\Api\Administration;

use App\Administration\AdminPage;
use App\Content\CustomLinkDetails;
use App\Content\CustomLinks;
use App\Content\LinkPlace;
use App\Shared\Api\ApiProblem;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Liens du menu en haut à droite et de la page de connexion. */
#[Route('/api/admin/links')]
#[IsGranted(AdminPage::CustomLinks->value)]
final readonly class CustomLinkController
{
    public function __construct(private CustomLinks $links)
    {
    }

    #[Route(methods: ['GET'])]
    public function list(): JsonResponse
    {
        return new JsonResponse(array_map(fn (LinkPlace $place): array => [
            'place' => $place->value,
            'statuses' => $place->statuses(),
            'links' => $this->links->at($place),
        ], LinkPlace::cases()));
    }

    #[Route(methods: ['POST'])]
    public function add(#[MapRequestPayload] NewLinkPlace $new, #[MapRequestPayload] CustomLinkDetails $details): JsonResponse
    {
        $this->links->add($new->place, $details);

        return new JsonResponse(null, 201);
    }

    #[Route('/{id}', methods: ['PUT'])]
    public function change(string $id, #[MapRequestPayload] CustomLinkDetails $details): JsonResponse
    {
        $this->links->change($id, $this->placeOf($id), $details);

        return new JsonResponse(null, 204);
    }

    #[Route('/{id}', methods: ['DELETE'])]
    public function remove(string $id): JsonResponse
    {
        $this->placeOf($id);
        $this->links->remove($id);

        return new JsonResponse(null, 204);
    }

    private function placeOf(string $id): LinkPlace
    {
        return $this->links->placeOf($id) ?? throw new ApiProblem(404, 'admin_page_lien_introuvable');
    }
}
