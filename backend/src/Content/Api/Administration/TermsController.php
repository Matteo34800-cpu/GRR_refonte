<?php

declare(strict_types=1);

namespace App\Content\Api\Administration;

use App\Administration\AdminPage;
use App\Content\ContentPages;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Conditions générales d'utilisation. */
#[Route('/api/admin/terms')]
#[IsGranted(AdminPage::Terms->value)]
final readonly class TermsController
{
    public function __construct(private ContentPages $pages)
    {
    }

    #[Route(methods: ['GET'])]
    public function show(): JsonResponse
    {
        return new JsonResponse($this->pages->source(ContentPages::TERMS));
    }

    #[Route(methods: ['PUT'])]
    public function change(#[MapRequestPayload] TermsText $terms): JsonResponse
    {
        $this->pages->write(ContentPages::TERMS, $terms->html, $terms->title);

        return new JsonResponse(null, 204);
    }
}
