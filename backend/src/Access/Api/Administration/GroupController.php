<?php

declare(strict_types=1);

namespace App\Access\Api\Administration;

use App\Access\Grants;
use App\Access\Group;
use App\Access\GroupDetails;
use App\Access\GroupRepository;
use App\Access\GroupVoter;
use App\Administration\AdminPage;
use App\Shared\Api\ApiProblem;
use App\User\User;
use App\User\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/admin/groups')]
#[IsGranted(AdminPage::Groups->value)]
final readonly class GroupController
{
    public function __construct(private GroupRepository $groups, private Grants $grants, private EntityManagerInterface $entityManager)
    {
    }

    #[Route(methods: ['GET'])]
    public function list(): JsonResponse
    {
        $counts = $this->groups->memberCounts();

        return new JsonResponse(array_map(static fn (Group $group): array => [
            'id' => $group->id(),
            ...self::details($group),
            'memberCount' => $counts[$group->id()] ?? 0,
        ], $this->groups->byName()));
    }

    #[Route('/{id:group}', requirements: ['id' => Requirement::DIGITS], methods: ['GET'])]
    public function show(Group $group, UserRepository $users, AuthorizationCheckerInterface $security): JsonResponse
    {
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
            'canChangeMembers' => $security->isGranted(GroupVoter::CHANGE_MEMBERS, $group),
        ]);
    }

    #[Route(methods: ['POST'])]
    public function create(#[MapRequestPayload] GroupDetails $details): JsonResponse
    {
        $this->denyTakenName($details->name);
        $group = new Group($details);
        $this->entityManager->persist($group);
        $this->entityManager->flush();

        return new JsonResponse(['id' => $group->id()], 201);
    }

    #[Route('/{id:group}', requirements: ['id' => Requirement::DIGITS], methods: ['PUT'])]
    public function update(Group $group, #[MapRequestPayload] GroupDetails $details): JsonResponse
    {
        $this->denyTakenName($details->name, $group);
        $group->configure($details);
        $this->entityManager->flush();

        return new JsonResponse(null, 204);
    }

    #[Route('/{id:group}/members', requirements: ['id' => Requirement::DIGITS], methods: ['PUT'])]
    #[IsGranted(GroupVoter::CHANGE_MEMBERS, 'group')]
    public function changeMembers(Group $group, #[MapRequestPayload] GroupMembers $chosen, UserRepository $users): JsonResponse
    {
        $people = $users->findBy(['login' => $chosen->members]);
        $this->groups->changeMembers($group, array_map(static fn (User $person): string => $person->getUserIdentifier(), $people));

        return new JsonResponse(null, 204);
    }

    /** Recalcule les droits des membres. */
    #[Route('/{id:group}/sync', requirements: ['id' => Requirement::DIGITS], methods: ['POST'])]
    public function sync(Group $group): JsonResponse
    {
        $this->grants->syncGroup($group->id());

        return new JsonResponse(null, 204);
    }

    #[Route('/{id:group}', requirements: ['id' => Requirement::DIGITS], methods: ['DELETE'])]
    public function delete(Group $group): JsonResponse
    {
        $this->groups->remove($group);

        return new JsonResponse(null, 204);
    }

    private function denyTakenName(string $name, ?Group $current = null): void
    {
        $owner = $this->groups->named($name);
        if (null !== $owner && $owner !== $current) {
            throw new ApiProblem(409, 'groupe_exist');
        }
    }

    /** @return array{name: string, description: string, isArchived: bool} */
    private static function details(Group $group): array
    {
        return ['name' => $group->name(), 'description' => $group->description(), 'isArchived' => $group->isArchived()];
    }
}
