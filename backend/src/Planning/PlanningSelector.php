<?php

declare(strict_types=1);

namespace App\Planning;

use App\Access\UserAccess;
use App\Access\UserAccessLoader;
use App\Resource\Area;
use App\Resource\AreaRepository;
use App\Resource\Room;
use App\Resource\RoomRepository;
use App\Settings\Settings;
use App\Shared\Api\ApiProblem;
use App\Shared\Database\Tables;
use App\User\User;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\Request;

/** Détermine le domaine et les ressources demandés dans l'adresse, ou ceux par défaut, et vérifie leur accès. */
final readonly class PlanningSelector
{
    public function __construct(
        private AreaRepository $areas,
        private RoomRepository $rooms,
        private UserAccessLoader $accessLoader,
        private Settings $settings,
        private Connection $connection,
        private Tables $tables,
    ) {
    }

    /** Paramètres lus, du plus précis au plus général : room, area, id_site. */
    public function select(Request $request, ?User $user): PlanningSelection
    {
        $access = $this->accessLoader->load($user);
        $roomId = $request->query->getInt('room');
        $areaId = $request->query->getInt('area');
        $room = $roomId ? $this->rooms->find($roomId) : null;
        $area = $room?->area() ?? ($areaId ? $this->areas->find($areaId) : null);
        if (!$area && ($roomId || $areaId)) {
            throw new ApiProblem(404, 'ressource_ou_domaine_non_defini');
        }
        $area ??= $this->firstArea($access, $request->query->getInt('id_site') ?: $this->defaultSiteId($user), (string) $request->getClientIp())
            ?? throw new ApiProblem(404, 'noareas');
        if (!$access->canSeeArea($area)) {
            throw new ApiProblem(403, 'norights');
        }

        return new PlanningSelection($user, $access, $area, $room, $this->visibleRooms($access, $area, $room));
    }

    /** Domaine demandé, ou celui de la ressource demandée, avec toutes ses ressources. */
    public function selectArea(Request $request, ?User $user): PlanningSelection
    {
        $selection = $this->select($request, $user);

        return new PlanningSelection($user, $selection->access, $selection->area, null, $this->visibleRooms($selection->access, $selection->area, null));
    }

    /**
     * Tous les domaines accessibles d'un site, ou de l'application quand il n'y a pas de sites.
     *
     * @return list<PlanningSelection>
     */
    public function selectSite(Request $request, ?User $user): array
    {
        $access = $this->accessLoader->load($user);
        $siteId = $this->isMultisite() ? ($request->query->getInt('id_site') ?: $this->defaultSiteId($user)) : null;
        $selections = [];
        foreach ($this->areas->inDisplayOrder() as $area) {
            if (!$access->canSeeArea($area) || (null !== $siteId && $area->site()?->id() !== $siteId)) {
                continue;
            }
            $rooms = array_values(array_filter($this->rooms->ofArea($area), $access->canSeeRoom(...)));
            if ([] !== $rooms) {
                $selections[] = new PlanningSelection($user, $access, $area, null, $rooms);
            }
        }

        return $selections ?: throw new ApiProblem(404, 'noareas');
    }

    /** Page d'accueil réglée par la personne, à défaut par l'administrateur. */
    public function home(Request $request, ?User $user): HomePage
    {
        $siteId = $this->defaultSiteId($user);
        $areaId = $user?->defaultArea() ?: $this->settings->int('default_area');
        if ($areaId <= 0) {
            $areaId = $this->firstArea($this->accessLoader->load($user), $siteId, (string) $request->getClientIp())?->id();
        }

        return HomePage::fromSetting($user?->defaultRoom() ?: $this->settings->int('default_room'), $areaId, $this->isMultisite() ? $siteId : null);
    }

    /** @return list<Room> */
    private function visibleRooms(UserAccess $access, Area $area, ?Room $room): array
    {
        $rooms = $room ? [$room] : $this->rooms->ofArea($area);
        if ([] === $rooms) {
            throw new ApiProblem(404, 'no_rooms_for_area');
        }
        $visible = array_values(array_filter($rooms, $access->canSeeRoom(...)));

        return $visible ?: throw new ApiProblem(403, 'droits_insuffisants_pour_voir_ressources');
    }

    /** Domaine réservé au poste utilisé, sinon le premier domaine libre d'accès, sinon le premier domaine ouvert à la personne. */
    private function firstArea(UserAccess $access, ?int $siteId, string $ip): ?Area
    {
        $areas = $this->areas->inDisplayOrder();
        foreach ($areas as $area) {
            if ('' !== $ip && $area->ipAddress() === $ip) {
                return $area;
            }
        }
        if ($this->isMultisite() && null !== $siteId) {
            $areas = array_filter($areas, static fn (Area $area): bool => $area->site()?->id() === $siteId);
        }
        $visible = array_filter($areas, $access->canSeeArea(...));
        $unrestricted = array_filter($visible, static fn (Area $area): bool => !$area->isRestricted());

        return array_values($unrestricted)[0] ?? array_values($visible)[0] ?? null;
    }

    private function defaultSiteId(?User $user): ?int
    {
        if ($user && $user->defaultSite() > 0) {
            return $user->defaultSite();
        }
        $id = $this->connection->fetchOne(
            \sprintf("SELECT id FROM %s WHERE access != 'r' ORDER BY id = ? DESC, id LIMIT 1", $this->tables->name('site')),
            [$this->settings->int('default_site')],
        );

        return is_numeric($id) ? (int) $id : null;
    }

    private function isMultisite(): bool
    {
        return $this->settings->bool('module_multisite');
    }
}
