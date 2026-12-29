<?php

declare(strict_types=1);

namespace App\Resource\Api\Administration;

use App\Administration\AdminPage;
use App\Resource\Multisite;
use App\Resource\ResourceDeletion;
use App\Resource\Site;
use App\Resource\SiteDetails;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/admin/sites')]
final readonly class SiteController
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    #[Route(methods: ['GET'])]
    #[IsGranted(AdminPage::Sites->value)]
    public function list(): JsonResponse
    {
        return new JsonResponse(array_map(
            static fn (Site $site): array => ['id' => $site->id(), ...get_object_vars($site->details())],
            $this->entityManager->getRepository(Site::class)->findBy([], ['name' => 'ASC', 'city' => 'ASC', 'id' => 'ASC']),
        ));
    }

    #[Route('/{id:site}', requirements: ['id' => Requirement::DIGITS], methods: ['GET'])]
    #[IsGranted(AdminPage::Sites->value)]
    public function show(Site $site): JsonResponse
    {
        return new JsonResponse($site->details());
    }

    #[Route(methods: ['POST'])]
    #[IsGranted(AdminPage::Sites->value)]
    public function create(Request $request): JsonResponse
    {
        $site = new Site(SiteDetails::fromPayload(Payload::of($request)));
        $this->entityManager->persist($site);
        $this->save();

        return new JsonResponse(['id' => $site->id()], 201);
    }

    #[Route('/{id:site}', requirements: ['id' => Requirement::DIGITS], methods: ['PUT'])]
    #[IsGranted(AdminPage::Sites->value)]
    public function update(Site $site, Request $request): JsonResponse
    {
        $site->configure(SiteDetails::fromPayload(Payload::of($request)));
        $this->save();

        return new JsonResponse(null, 204);
    }

    #[Route('/{id:site}', requirements: ['id' => Requirement::DIGITS], methods: ['DELETE'])]
    #[IsGranted(AdminPage::Sites->value)]
    public function delete(Site $site, ResourceDeletion $deletion): JsonResponse
    {
        $deletion->deleteSite($site);

        return new JsonResponse(null, 204);
    }

    #[Route('/module', methods: ['PUT'], priority: 1)]
    #[IsGranted(AdminPage::GeneralSettings->value)]
    public function toggleModule(Request $request, Multisite $multisite): JsonResponse
    {
        // Le réglage concerne toute l'application
        Payload::of($request)->bool('isEnabled') ? $multisite->enable() : $multisite->disable();

        return new JsonResponse(null, 204);
    }

    private function save(): void
    {
        try {
            $this->entityManager->flush();
        } catch (UniqueConstraintViolationException) {
            throw new ApiProblem(409, 'Un site porte déjà ce code ou ce nom.');
        }
    }
}
