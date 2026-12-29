<?php

declare(strict_types=1);

namespace App\Access;

use App\Resource\Area;
use App\Resource\Room;
use App\Resource\Site;

/** Tous les droits d'une personne sur les sites, domaines et ressources. Créé par UserAccessLoader. */
final readonly class UserAccess
{
    /**
     * @param AccessLevel $baseLevel         niveau donné par le statut du compte, sans droit particulier
     * @param list<int>   $administeredSites
     * @param list<int>   $administeredAreas
     * @param list<int>   $managedRooms
     * @param list<int>   $openedSites       sites restreints ouverts à cette personne
     * @param list<int>   $openedAreas       domaines restreints ouverts à cette personne
     * @param list<int>   $openedBookings    ressources à réservation restreinte ouvertes à cette personne
     */
    public function __construct(
        private AccessLevel $baseLevel,
        public bool $managesUsers = false,
        private array $administeredSites = [],
        private array $administeredAreas = [],
        private array $managedRooms = [],
        private array $openedSites = [],
        private array $openedAreas = [],
        private array $openedBookings = [],
    ) {
    }

    /** Niveau le plus élevé, toutes ressources confondues. */
    public function highestLevel(): AccessLevel
    {
        return match (true) {
            AccessLevel::User !== $this->baseLevel => $this->baseLevel,
            [] !== $this->administeredSites => AccessLevel::SiteAdministrator,
            [] !== $this->administeredAreas => AccessLevel::AreaAdministrator,
            [] !== $this->managedRooms => AccessLevel::RoomManager,
            default => $this->baseLevel,
        };
    }

    public function levelOn(Room $room): AccessLevel
    {
        $level = $this->levelOnArea($room->area());

        return AccessLevel::User === $level && \in_array($room->id(), $this->managedRooms, true) ? AccessLevel::RoomManager : $level;
    }

    /** Droits valables sur toutes les ressources du domaine. */
    public function levelOnArea(Area $area): AccessLevel
    {
        return match (true) {
            AccessLevel::User !== $this->baseLevel => $this->baseLevel,
            $this->administersSiteOf($area) => AccessLevel::SiteAdministrator,
            \in_array($area->id(), $this->administeredAreas, true) => AccessLevel::AreaAdministrator,
            default => $this->baseLevel,
        };
    }

    public function administersSite(Site $site): bool
    {
        return AccessLevel::Administrator === $this->baseLevel || \in_array($site->id(), $this->administeredSites, true);
    }

    public function canSeeSite(Site $site): bool
    {
        return !$site->isRestricted()
            || AccessLevel::Administrator === $this->baseLevel
            || \in_array($site->id(), [...$this->administeredSites, ...$this->openedSites], true);
    }

    public function canSeeArea(Area $area): bool
    {
        return !$area->isRestricted()
            || AccessLevel::Administrator === $this->baseLevel
            || $this->administersSiteOf($area)
            || \in_array($area->id(), $this->openedAreas, true);
    }

    public function canSeeRoom(Room $room): bool
    {
        return $this->levelOn($room)->atLeast($room->minimumLevelToSee());
    }

    /** Certaines ressources ne sont réservables que par une liste de personnes. */
    public function isOnBookingListOf(Room $room): bool
    {
        return !$room->hasBookingList()
            || $this->levelOn($room)->atLeast(AccessLevel::RoomManager)
            || \in_array($room->id(), $this->openedBookings, true);
    }

    public function canAdministrate(): bool
    {
        return $this->managesUsers || $this->highestLevel()->atLeast(AccessLevel::AreaAdministrator);
    }

    private function administersSiteOf(Area $area): bool
    {
        return null !== $area->site() && \in_array($area->site()->id(), $this->administeredSites, true);
    }
}
