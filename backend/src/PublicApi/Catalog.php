<?php

declare(strict_types=1);

namespace App\PublicApi;

use App\Access\UserAccess;
use App\Resource\Area;
use App\Resource\AreaRepository;
use App\Resource\Room;
use App\Resource\RoomRepository;

/** Domaines et ressources que la personne peut voir. Les autres sont annoncés comme introuvables. */
final readonly class Catalog
{
    public function __construct(private AreaRepository $areas, private RoomRepository $rooms)
    {
    }

    /** @return list<Area> */
    public function areas(UserAccess $access, ?int $siteId = null): array
    {
        return array_values(array_filter(
            $this->areas->inDisplayOrder(),
            static fn (Area $area): bool => $access->canSeeArea($area) && (null === $siteId || $area->site()?->id() === $siteId),
        ));
    }

    public function area(int $id, UserAccess $access): Area
    {
        $area = $this->areas->find($id);

        return $area && $access->canSeeArea($area) ? $area : throw PublicApiProblem::notFound('Domaine introuvable.');
    }

    /** @return list<Room> */
    public function rooms(Area $area, UserAccess $access): array
    {
        return array_values(array_filter($this->rooms->ofArea($area), $access->canSeeRoom(...)));
    }

    public function room(int $id, UserAccess $access): Room
    {
        $room = $this->rooms->find($id);

        return $room && $this->isVisible($room, $access) ? $room : throw PublicApiProblem::notFound('Ressource introuvable.');
    }

    /** @return list<Room> ressources d'une recherche : une seule, celles d'un domaine, ou toutes */
    public function search(UserAccess $access, ?int $roomId, ?int $areaId): array
    {
        if (null !== $roomId) {
            $room = $this->room($roomId, $access);

            return null === $areaId || $room->area()->id() === $areaId ? [$room] : throw PublicApiProblem::notFound('Ressource introuvable.');
        }
        $areas = null === $areaId ? $this->areas($access) : [$this->area($areaId, $access)];

        return array_merge(...array_map(fn (Area $area): array => $this->rooms($area, $access), $areas));
    }

    public function isVisible(Room $room, UserAccess $access): bool
    {
        return $access->canSeeArea($room->area()) && $access->canSeeRoom($room);
    }
}
