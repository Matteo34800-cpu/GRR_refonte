<?php

declare(strict_types=1);

namespace App\Administration\Settings;

use App\Administration\AdminPage;
use App\Administration\AdminPageVoter;
use App\Shared\Api\ApiProblem;
use App\User\User;
use OpenApi\Attributes as OA;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Lit et enregistre n'importe quelle page de réglages. */
#[Route('/api/admin/settings/{page}')]
#[IsGranted(AdminPageVoter::OPEN, 'page')]
final readonly class SettingsController
{
    /** @param iterable<SettingsForm> $forms */
    public function __construct(#[AutowireIterator(SettingsForm::class)] private iterable $forms)
    {
    }

    #[Route(methods: ['GET'])]
    public function show(AdminPage $page): JsonResponse
    {
        $form = $this->form($page);

        return new JsonResponse(['values' => $form->values(), 'context' => (object) $form->context()]);
    }

    #[OA\RequestBody(description: 'Valeur de chaque réglage, comme dans « values » à la lecture', required: true, content: new OA\JsonContent(type: 'object'))]
    #[Route(methods: ['PUT'])]
    public function save(AdminPage $page, Request $request, #[CurrentUser] User $user): JsonResponse
    {
        $notices = $this->form($page)->save($request->getPayload(), $user);

        return new JsonResponse(['notices' => $notices]);
    }

    private function form(AdminPage $page): SettingsForm
    {
        foreach ($this->forms as $form) {
            if ($form->page() === $page) {
                return $form;
            }
        }
        throw new ApiProblem(404, 'invalid_parameters');
    }
}
