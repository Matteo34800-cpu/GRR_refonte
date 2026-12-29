<?php

declare(strict_types=1);

namespace App\Administration\Settings;

use App\Administration\AdminPage;
use App\Settings\CustomStyles;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Retour aux couleurs de départ et CSS ajouté au site. Les couleurs s'enregistrent comme les autres réglages. */
#[Route('/api/admin/styles')]
#[IsGranted(AdminPage::Colors->value)]
final readonly class CustomStyleAdministrationController
{
    public function __construct(private CustomStyles $styles)
    {
    }

    #[Route('/colors', methods: ['DELETE'])]
    public function resetColors(): JsonResponse
    {
        $this->styles->resetColors();

        return new JsonResponse(null, 204);
    }

    /** Un texte vide retire la feuille. */
    #[Route('/css', methods: ['PUT'])]
    public function writeCss(Request $request): JsonResponse
    {
        $css = Payload::of($request)->string('css');
        if (!CustomStyles::isAcceptable($css)) {
            throw new ApiProblem(422, 'admin_msg_css_interdit');
        }
        $this->styles->writeCss($css);

        return new JsonResponse(null, 204);
    }
}
