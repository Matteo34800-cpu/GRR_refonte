<?php

declare(strict_types=1);

namespace App\Content\Api\Administration;

use App\Administration\AdminGuard;
use App\Administration\AdminPage;
use App\Content\ContentPages;
use App\Shared\Api\Payload;
use App\User\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Conditions générales d'utilisation. */
#[Route('/api/admin/terms')]
final readonly class TermsController
{
    public function __construct(private AdminGuard $guard, private ContentPages $pages)
    {
    }

    #[Route(methods: ['GET'])]
    public function show(#[CurrentUser] ?User $user): JsonResponse
    {
        $this->guard->open(AdminPage::Terms, $user);

        return new JsonResponse($this->pages->source(ContentPages::TERMS));
    }

    #[Route(methods: ['PUT'])]
    public function change(Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        $this->guard->open(AdminPage::Terms, $user);
        $payload = Payload::of($request);
        $this->pages->write(ContentPages::TERMS, $payload->string('html'), $payload->string('title'));

        return new JsonResponse(null, 204);
    }
}
