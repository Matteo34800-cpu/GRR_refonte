<?php

declare(strict_types=1);

namespace App\Access;

use App\Resource\Area;
use App\Resource\AreaRepository;
use App\Resource\Room;
use App\Resource\RoomRepository;
use App\Resource\Site;
use App\User\User;
use App\User\UserRepository;
use Doctrine\ORM\EntityManagerInterface;

/** Lieux sur lesquels une personne peut donner un droit, et à qui. */
final readonly class GrantPlaces
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private AreaRepository $areas,
        private RoomRepository $rooms,
        private UserRepository $users,
        private UserAccessLoader $accessLoader,
    ) {
    }

    /** @return list<Site|Area|Room> */
    public function of(Grant $grant, UserAccess $access): array
    {
        $areas = $this->areas->inDisplayOrder();
        $rooms = fn (): array => array_merge(...array_map($this->rooms->ofArea(...), $areas));

        return array_values(match ($grant) {
            Grant::SiteAdministration => $this->sites(),
            Grant::SiteAccess => array_filter($this->sites(), static fn (Site $site): bool => $site->isRestricted() && $access->administersSite($site)),
            Grant::AreaAdministration => $areas,
            Grant::AreaAccess => array_filter($areas, static fn (Area $area): bool => $area->isRestricted() && $access->levelOnArea($area)->atLeast(AccessLevel::AreaAdministrator)),
            Grant::RoomManagement => array_filter($rooms(), static fn (Room $room): bool => $access->canSeeRoom($room) && $access->levelOn($room)->atLeast(AccessLevel::AreaAdministrator)),
            Grant::RoomBooking => array_filter($rooms(), static fn (Room $room): bool => $room->hasBookingList() && $access->levelOn($room)->atLeast(AccessLevel::RoomManager)),
        });
    }

    /** @return list<User> comptes actifs qui peuvent recevoir ce droit sur ce lieu */
    public function candidates(Grant $grant, Site|Area|Room $place): array
    {
        $isAllowed = match (true) {
            // Ces droits supposent d'avoir déjà accès au domaine ou à la ressource
            Grant::RoomManagement === $grant && $place instanceof Room => $this->seesArea($place->area()),
            Grant::AreaAdministration === $grant && $place instanceof Area => $this->seesArea($place),
            Grant::RoomBooking === $grant && $place instanceof Room && $place->minimumLevelToSee() > AccessLevel::Visitor->value => fn (User $user): bool => $this->accessLoader->load($user)->canSeeRoom($place),
            default => static fn (): bool => true,
        };

        return array_values(array_filter($this->users->active(), static fn (User $user): bool => \in_array($user->status(), $grant->statuses(), true) && $isAllowed($user)));
    }

    /** @return \Closure(User): bool */
    private function seesArea(Area $area): \Closure
    {
        // Ne pas lire les droits de tout le monde quand le domaine est ouvert à tous
        return fn (User $user): bool => !$area->isRestricted() || $this->accessLoader->load($user)->canSeeArea($area);
    }

    /** @return list<Site> */
    private function sites(): array
    {
        return $this->entityManager->getRepository(Site::class)->findBy([], ['name' => 'ASC']);
    }
}
