<?php

declare(strict_types=1);

namespace App\Content\Api\Administration;

use App\Administration\AdminGuard;
use App\Administration\AdminPage;
use App\Content\ContentPages;
use App\Content\CustomLinkDetails;
use App\Content\CustomLinks;
use App\Content\LinkPlace;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;
use App\User\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Liens du menu en haut à droite et de la page de connexion. */
#[Route('/api/admin/links')]
final readonly class CustomLinkController
{
    private const MAX_ORDER = 32767;

    public function __construct(private AdminGuard $guard, private CustomLinks $links)
    {
    }

    #[Route(methods: ['GET'])]
    public function list(#[CurrentUser] ?User $user): JsonResponse
    {
        $this->guard->open(AdminPage::CustomLinks, $user);

        return new JsonResponse(array_map(fn (LinkPlace $place): array => [
            'place' => $place->value,
            'statuses' => $place->statuses(),
            'links' => $this->links->at($place),
        ], LinkPlace::cases()));
    }

    #[Route(methods: ['POST'])]
    public function add(Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        $this->guard->open(AdminPage::CustomLinks, $user);
        $payload = Payload::of($request);
        $place = LinkPlace::tryFrom($payload->int('place')) ?? throw new ApiProblem(400, 'invalid_parameters');
        $this->links->add($place, self::details($payload, $place));

        return new JsonResponse(null, 201);
    }

    #[Route('/{id}', methods: ['PUT'])]
    public function change(string $id, Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        $this->guard->open(AdminPage::CustomLinks, $user);
        $this->links->change($id, self::details(Payload::of($request), $this->placeOf($id)));

        return new JsonResponse(null, 204);
    }

    #[Route('/{id}', methods: ['DELETE'])]
    public function remove(string $id, #[CurrentUser] ?User $user): JsonResponse
    {
        $this->guard->open(AdminPage::CustomLinks, $user);
        $this->placeOf($id);
        $this->links->remove($id);

        return new JsonResponse(null, 204);
    }

    private function placeOf(string $id): LinkPlace
    {
        return $this->links->placeOf($id) ?? throw new ApiProblem(404, 'admin_page_lien_introuvable');
    }

    private static function details(Payload $payload, LinkPlace $place): CustomLinkDetails
    {
        $status = $payload->string('minimumStatus');
        $details = new CustomLinkDetails(
            title: $payload->string('title'),
            url: $payload->string('url'),
            minimumStatus: \in_array($status, $place->statuses(), true) ? $status : ContentPages::FOR_EVERYONE,
            opensNewTab: $payload->bool('opensNewTab'),
            order: max(-self::MAX_ORDER, min(self::MAX_ORDER, $payload->int('order'))),
        );

        return match (true) {
            '' === $details->title || '' === $details->url => throw new ApiProblem(422, 'admin_page_champs_obligatoires'),
            !$details->hasSafeUrl() => throw new ApiProblem(422, 'admin_page_lien_invalide'),
            default => $details,
        };
    }
}
