<?php

declare(strict_types=1);

namespace App\Resource\Api\Administration;

use App\Administration\AdminGuard;
use App\Administration\AdminPage;
use App\Resource\Multisite;
use App\Resource\ResourceDeletion;
use App\Resource\Site;
use App\Resource\SiteDetails;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;
use App\User\User;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/admin/sites')]
final readonly class SiteController
{
    public function __construct(private AdminGuard $guard, private EntityManagerInterface $entityManager)
    {
    }

    #[Route(methods: ['GET'])]
    public function list(#[CurrentUser] ?User $user): JsonResponse
    {
        $this->guard->open(AdminPage::Sites, $user);

        return new JsonResponse(array_map(
            static fn (Site $site): array => ['id' => $site->id(), ...get_object_vars($site->details())],
            $this->entityManager->getRepository(Site::class)->findBy([], ['name' => 'ASC', 'city' => 'ASC', 'id' => 'ASC']),
        ));
    }

    #[Route('/{id}', requirements: ['id' => Requirement::DIGITS], methods: ['GET'])]
    public function show(int $id, #[CurrentUser] ?User $user): JsonResponse
    {
        return new JsonResponse($this->open($id, $user)->details());
    }

    #[Route(methods: ['POST'])]
    public function create(Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        $this->guard->open(AdminPage::Sites, $user);
        $site = new Site(SiteDetails::fromPayload(Payload::of($request)));
        $this->entityManager->persist($site);
        $this->save();

        return new JsonResponse(['id' => $site->id()], 201);
    }

    #[Route('/{id}', requirements: ['id' => Requirement::DIGITS], methods: ['PUT'])]
    public function update(int $id, Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        $this->open($id, $user)->configure(SiteDetails::fromPayload(Payload::of($request)));
        $this->save();

        return new JsonResponse(null, 204);
    }

    #[Route('/{id}', requirements: ['id' => Requirement::DIGITS], methods: ['DELETE'])]
    public function delete(int $id, #[CurrentUser] ?User $user, ResourceDeletion $deletion): JsonResponse
    {
        $deletion->deleteSite($this->open($id, $user));

        return new JsonResponse(null, 204);
    }

    #[Route('/module', methods: ['PUT'], priority: 1)]
    public function toggleModule(Request $request, #[CurrentUser] ?User $user, Multisite $multisite): JsonResponse
    {
        // Le réglage concerne toute l'application
        $this->guard->open(AdminPage::GeneralSettings, $user);
        Payload::of($request)->bool('isEnabled') ? $multisite->enable() : $multisite->disable();

        return new JsonResponse(null, 204);
    }

    private function open(int $id, ?User $user): Site
    {
        $this->guard->open(AdminPage::Sites, $user);

        return $this->entityManager->find(Site::class, $id) ?? throw new ApiProblem(404, 'invalid_parameters');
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
