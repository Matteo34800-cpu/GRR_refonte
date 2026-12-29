<?php

declare(strict_types=1);

namespace App\Access\Api\Administration;

use App\Access\AccessLevel;
use App\Access\Grants;
use App\Access\Group;
use App\Access\GroupRepository;
use App\Access\UserAccess;
use App\Administration\AdminGuard;
use App\Administration\AdminPage;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;
use App\User\User;
use App\User\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/admin/groups')]
final readonly class GroupController
{
    public function __construct(private AdminGuard $guard, private GroupRepository $groups, private Grants $grants, private EntityManagerInterface $entityManager)
    {
    }

    #[Route(methods: ['GET'])]
    public function list(#[CurrentUser] ?User $user): JsonResponse
    {
        $this->guard->open(AdminPage::Groups, $user);
        $counts = $this->groups->memberCounts();

        return new JsonResponse(array_map(static fn (Group $group): array => [
            'id' => $group->id(),
            ...self::details($group),
            'memberCount' => $counts[$group->id()] ?? 0,
        ], $this->groups->byName()));
    }

    #[Route('/{id}', requirements: ['id' => Requirement::DIGITS], methods: ['GET'])]
    public function show(int $id, #[CurrentUser] ?User $user, UserRepository $users): JsonResponse
    {
        $access = $this->guard->open(AdminPage::Groups, $user);
        $group = $this->find($id);
        $members = $this->groups->members($group);

        return new JsonResponse([
            ...self::details($group),
            'members' => $members,
            // Un membre reste affiché même si son compte n'est plus actif
            'people' => array_values(array_map(
                static fn (User $person): array => ['login' => $person->getUserIdentifier(), 'name' => $person->lastName().' '.$person->firstName(), 'isActive' => $person->isActive()],
                array_filter(
                    $users->findBy([], ['lastName' => 'ASC', 'firstName' => 'ASC']),
                    static fn (User $person): bool => $person->isActive() || \in_array($person->getUserIdentifier(), $members, true),
                ),
            )),
            'canChangeMembers' => $this->canChangeMembers($group, $access),
        ]);
    }

    #[Route(methods: ['POST'])]
    public function create(Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        $this->guard->open(AdminPage::Groups, $user);
        $group = new Group(...$this->read($request));
        $this->entityManager->persist($group);
        $this->entityManager->flush();

        return new JsonResponse(['id' => $group->id()], 201);
    }

    #[Route('/{id}', requirements: ['id' => Requirement::DIGITS], methods: ['PUT'])]
    public function update(int $id, Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        $this->guard->open(AdminPage::Groups, $user);
        $group = $this->find($id);
        $group->configure(...$this->read($request, $group));
        $this->entityManager->flush();

        return new JsonResponse(null, 204);
    }

    #[Route('/{id}/members', requirements: ['id' => Requirement::DIGITS], methods: ['PUT'])]
    public function changeMembers(int $id, Request $request, #[CurrentUser] ?User $user, UserRepository $users): JsonResponse
    {
        $access = $this->guard->open(AdminPage::Groups, $user);
        $group = $this->find($id);
        if (!$this->canChangeMembers($group, $access)) {
            throw new ApiProblem(403, 'norights');
        }
        $people = $users->findBy(['login' => Payload::of($request)->strings('members')]);
        $this->groups->changeMembers($group, array_map(static fn (User $person): string => $person->getUserIdentifier(), $people));

        return new JsonResponse(null, 204);
    }

    /** Recalcule les droits des membres. */
    #[Route('/{id}/sync', requirements: ['id' => Requirement::DIGITS], methods: ['POST'])]
    public function sync(int $id, #[CurrentUser] ?User $user): JsonResponse
    {
        $this->guard->open(AdminPage::Groups, $user);
        $this->grants->syncGroup($this->find($id)->id());

        return new JsonResponse(null, 204);
    }

    #[Route('/{id}', requirements: ['id' => Requirement::DIGITS], methods: ['DELETE'])]
    public function delete(int $id, #[CurrentUser] ?User $user): JsonResponse
    {
        $this->guard->open(AdminPage::Groups, $user);
        $this->groups->remove($this->find($id));

        return new JsonResponse(null, 204);
    }

    /** Sinon un gestionnaire d'utilisateurs pourrait se donner lui-même les droits d'un groupe administrateur. */
    private function canChangeMembers(Group $group, UserAccess $access): bool
    {
        return AccessLevel::Administrator === $access->highestLevel() || !\in_array($group->id(), $this->grants->powerfulGroups(), true);
    }

    private function find(int $id): Group
    {
        return $this->groups->find($id) ?? throw new ApiProblem(404, 'invalid_parameters');
    }

    /** @return array{name: string, description: string, isArchived: bool} */
    private function read(Request $request, ?Group $current = null): array
    {
        $payload = Payload::of($request);
        $name = $payload->string('name') ?: throw new ApiProblem(422, 'please_enter_name');
        $owner = $this->groups->named($name);
        if (null !== $owner && $owner !== $current) {
            throw new ApiProblem(409, 'groupe_exist');
        }

        return ['name' => $name, 'description' => $payload->string('description'), 'isArchived' => $payload->bool('isArchived')];
    }

    /** @return array{name: string, description: string, isArchived: bool} */
    private static function details(Group $group): array
    {
        return ['name' => $group->name(), 'description' => $group->description(), 'isArchived' => $group->isArchived()];
    }
}
