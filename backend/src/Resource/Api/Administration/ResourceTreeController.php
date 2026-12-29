<?php

declare(strict_types=1);

namespace App\Resource\Api\Administration;

use App\Access\AccessLevel;
use App\Access\UserAccess;
use App\Administration\AdminGuard;
use App\Administration\AdminPage;
use App\Resource\Area;
use App\Resource\AreaRepository;
use App\Resource\Multisite;
use App\Resource\Room;
use App\Resource\RoomRepository;
use App\Resource\Site;
use App\User\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Domaines et ressources qu'une personne administre, dans un site si le module est activé. */
final readonly class ResourceTreeController
{
    public function __construct(
        private AreaRepository $areas,
        private RoomRepository $rooms,
        private EntityManagerInterface $entityManager,
        private Multisite $multisite,
    ) {
    }

    #[Route('/api/admin/resources', methods: ['GET'])]
    public function __invoke(Request $request, #[CurrentUser] ?User $user, AdminGuard $guard): JsonResponse
    {
        $access = $guard->open(AdminPage::Rooms, $user);
        $isMultisite = $this->multisite->isEnabled();
        $areas = array_filter($this->areas->inDisplayOrder(), static fn (Area $area): bool => $access->levelOnArea($area)->atLeast(AccessLevel::AreaAdministrator));
        $sites = $isMultisite ? $this->sites($access, $areas) : [];
        $site = $this->selectedSite($request, $sites);
        if ($isMultisite) {
            $areas = array_filter($areas, static fn (Area $area): bool => null !== $site && $area->site() === $site);
        }

        return new JsonResponse([
            'isMultisite' => $isMultisite,
            'canToggleMultisite' => AccessLevel::Administrator === $access->highestLevel(),
            'sites' => array_map(static fn (Site $site): array => ['id' => $site->id(), 'name' => $site->name()], $sites),
            'siteId' => $site?->id(),
            'canAddArea' => null === $site ? AccessLevel::Administrator === $access->highestLevel() : $access->administersSite($site),
            'areas' => array_values(array_map(fn (Area $area): array => $this->presentArea($area, $access), $areas)),
        ]);
    }

    /**
     * @param array<Area> $areas
     *
     * @return list<Site>
     */
    private function sites(UserAccess $access, array $areas): array
    {
        return array_values(array_filter(
            $this->entityManager->getRepository(Site::class)->findBy([], ['name' => 'ASC']),
            static fn (Site $site): bool => $access->administersSite($site)
                || [] !== array_filter($areas, static fn (Area $area): bool => $area->site() === $site),
        ));
    }

    /** @param list<Site> $sites */
    private function selectedSite(Request $request, array $sites): ?Site
    {
        if (1 === \count($sites)) {
            return $sites[0];
        }
        $area = $this->areas->find($request->query->getInt('area'));
        $id = $area?->site()?->id() ?? $request->query->getInt('site');
        foreach ($sites as $site) {
            if ($site->id() === $id) {
                return $site;
            }
        }

        return null;
    }

    /** @return array<string, mixed> */
    private function presentArea(Area $area, UserAccess $access): array
    {
        $rooms = array_filter($this->rooms->ofArea($area), $access->canSeeRoom(...));

        return [
            'id' => $area->id(),
            'name' => $area->name(),
            'isRestricted' => $area->isRestricted(),
            'canDelete' => $access->levelOnArea($area)->atLeast(AccessLevel::SiteAdministrator),
            'rooms' => array_values(array_map(static fn (Room $room): array => [
                'id' => $room->id(),
                'name' => $room->name(),
                'description' => $room->description(),
                'capacity' => $room->capacity(),
                'isAvailable' => $room->isAvailable(),
                'hasBookingList' => $room->hasBookingList(),
                'isConfidential' => $room->isConfidential(),
            ], $rooms)),
        ];
    }
}
