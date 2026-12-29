<?php

declare(strict_types=1);

namespace App\Access\Api\Administration;

use App\Access\Grant;
use App\Access\GrantPlaces;
use App\Access\Grants;
use App\Access\Group;
use App\Access\GroupRepository;
use App\Administration\AdminGuard;
use App\Resource\Area;
use App\Resource\Room;
use App\Resource\Site;
use App\Shared\Api\ApiProblem;
use App\Shared\Api\Payload;
use App\User\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Donne ou retire un droit, sur un lieu ou sur plusieurs ressources à la fois. */
#[Route('/api/admin/grants/{grant}')]
final readonly class GrantController
{
    public function __construct(private AdminGuard $guard, private GrantPlaces $places, private Grants $grants, private GroupRepository $groups)
    {
    }

    /** Lieux sur lesquels cette personne peut donner ce droit. */
    #[Route(methods: ['GET'])]
    public function places(Grant $grant, #[CurrentUser] ?User $user): JsonResponse
    {
        return new JsonResponse(array_map(static function (Site|Area|Room $place): array {
            $area = $place instanceof Room ? $place->area() : null;

            return [
                'id' => $place->id(),
                'name' => $place->name(),
                'area' => null === $area ? null : ['id' => $area->id(), 'name' => $area->name(), 'site' => $area->site()?->name()],
            ];
        }, $this->places->of($grant, $this->guard->open($grant->page(), $user))));
    }

    /** « places » : identifiants séparés par des virgules. */
    #[Route('/holders', methods: ['GET'])]
    public function holders(Grant $grant, Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        $ids = array_map(intval(...), explode(',', $request->query->getString('places')));
        $place = $this->open($grant, $ids, $user);
        $people = $this->grants->people($grant, $ids);
        $holders = array_column($people, 'login');
        $groups = $this->grants->groups($grant, $ids);

        return new JsonResponse([
            'people' => $people,
            'availablePeople' => array_values(array_map(
                static fn (User $candidate): array => ['login' => $candidate->getUserIdentifier(), 'name' => $candidate->lastName().' '.$candidate->firstName()],
                array_filter($this->places->candidates($grant, $place), static fn (User $candidate): bool => !\in_array($candidate->getUserIdentifier(), $holders, true)),
            )),
            'groups' => $groups,
            'availableGroups' => array_values(array_map(
                static fn (Group $group): array => ['id' => $group->id(), 'name' => $group->name()],
                array_filter($this->groups->byName(), static fn (Group $group): bool => !$group->isArchived() || \in_array($group->id(), $groups, true)),
            )),
        ]);
    }

    #[Route('/people', methods: ['PUT'])]
    public function givePeople(Grant $grant, Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        $payload = Payload::of($request);
        $ids = $payload->ints('places');
        $place = $this->open($grant, $ids, $user);
        $known = [
            ...array_column(array_filter($this->grants->people($grant, $ids), static fn (array $person): bool => null === $person['group']), 'login'),
            ...array_map(static fn (User $candidate): string => $candidate->getUserIdentifier(), $this->places->candidates($grant, $place)),
        ];
        $this->grants->givePeople($grant, $ids, array_values(array_intersect($payload->strings('logins'), $known)));

        return new JsonResponse(null, 204);
    }

    #[Route('/groups', methods: ['PUT'])]
    public function giveGroups(Grant $grant, Request $request, #[CurrentUser] ?User $user): JsonResponse
    {
        $payload = Payload::of($request);
        $ids = $payload->ints('places');
        $this->open($grant, $ids, $user);
        $known = array_map(static fn (Group $group): int => $group->id(), $this->groups->findAll());
        $this->grants->giveGroups($grant, $ids, array_values(array_intersect($payload->ints('groups'), $known)));

        return new JsonResponse(null, 204);
    }

    /**
     * @param list<int> $ids
     *
     * @phpstan-assert non-empty-list<int> $ids
     *
     * @return Site|Area|Room le premier des lieux demandés
     */
    private function open(Grant $grant, array $ids, ?User $user): Site|Area|Room
    {
        $allowed = [];
        foreach ($this->places->of($grant, $this->guard->open($grant->page(), $user)) as $place) {
            $allowed[$place->id()] = $place;
        }
        if ([] === $ids || [] !== array_diff($ids, array_keys($allowed))) {
            throw new ApiProblem(403, 'norights');
        }

        return $allowed[$ids[0]];
    }
}
