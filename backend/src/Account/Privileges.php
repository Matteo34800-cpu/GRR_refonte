<?php

declare(strict_types=1);

namespace App\Account;

use App\Access\Grant;
use App\Access\Grants;
use App\Resource\Area;
use App\Resource\AreaRepository;
use App\Resource\Room;
use App\Resource\RoomRepository;
use App\Resource\Site;
use App\Settings\Settings;
use App\Shared\Database\Tables;
use App\User\User;
use App\User\UserStatus;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;

/** Résume les droits particuliers des comptes, pour ceux qui les gèrent. */
final readonly class Privileges
{
    public function __construct(
        private Grants $grants,
        private AreaRepository $areas,
        private RoomRepository $rooms,
        private EntityManagerInterface $entityManager,
        private Connection $connection,
        private Tables $tables,
        private Settings $settings,
    ) {
    }

    /**
     * @param list<User> $users
     *
     * @return array<string, list<string>> par identifiant : site, area, access, room, users, mails
     */
    public function summaries(array $users): array
    {
        $isMultisite = $this->settings->bool('module_multisite');
        $holders = array_map(array_flip(...), [
            ...($isMultisite ? ['site' => $this->grants->logins(Grant::SiteAdministration)] : []),
            'area' => $this->grants->logins(Grant::AreaAdministration),
            'access' => $this->grants->logins(Grant::AreaAccess),
            'room' => $this->grants->logins(Grant::RoomManagement),
        ]);
        $notified = array_flip($this->connection->fetchFirstColumn("SELECT DISTINCT UPPER(login) FROM {$this->tables->name('j_mailuser_room')}"));
        $summaries = [];
        foreach ($users as $user) {
            $login = $user->getUserIdentifier();
            // Un administrateur a tous les droits sans qu'ils lui soient donnés
            $privileges = array_keys(array_filter($holders, static fn (array $logins): bool => $user->isAdministrator() || isset($logins[$login])));
            if (UserStatus::UserManager === $user->status()) {
                $privileges[] = 'users';
            }
            if (isset($notified[$login])) {
                $privileges[] = 'mails';
            }
            $summaries[$login] = $privileges;
        }

        return $summaries;
    }

    /** @return array{sites: list<array<string, mixed>>, areas: list<array<string, mixed>>, bookableRooms: list<array{id: int, name: string}>} */
    public function of(User $user): array
    {
        $managed = $this->grants->placesOf($user, Grant::RoomManagement);
        $notified = array_map(intval(...), $this->connection->fetchFirstColumn("SELECT id_room FROM {$this->tables->name('j_mailuser_room')} WHERE login = ?", [$user->getUserIdentifier()]));
        $areas = $this->areas->inDisplayOrder();
        $describe = static function (Site|Area $place, array $rooms, array $administered, array $opened) use ($managed, $notified): array {
            $among = static fn (array $ids): array => array_values(array_map(
                static fn (Room $room): string => $room->name(),
                array_filter($rooms, static fn (Room $room): bool => \in_array($room->id(), $ids, true)),
            ));
            $managedNames = $among($managed);

            return [
                'name' => $place->name(),
                'isRestricted' => $place->isRestricted(),
                'administers' => \in_array($place->id(), $administered, true),
                'hasAccess' => $place->isRestricted() && \in_array($place->id(), $opened, true),
                'managesAllRooms' => [] !== $rooms && \count($managedNames) === \count($rooms),
                'managedRooms' => $managedNames,
                'notifiedRooms' => $among($notified),
            ];
        };
        $hasSome = static fn (array $place): bool => $place['administers'] || $place['hasAccess'] || [] !== $place['managedRooms'] || [] !== $place['notifiedRooms'];

        $sites = $this->settings->bool('module_multisite') ? $this->entityManager->getRepository(Site::class)->findBy([], ['name' => 'ASC']) : [];
        [$administeredSites, $openedSites] = [$this->grants->placesOf($user, Grant::SiteAdministration), $this->grants->placesOf($user, Grant::SiteAccess)];
        [$administeredAreas, $openedAreas] = [$this->grants->placesOf($user, Grant::AreaAdministration), $this->grants->placesOf($user, Grant::AreaAccess)];

        return [
            'sites' => array_values(array_filter(array_map(fn (Site $site): array => $describe(
                $site,
                array_merge(...array_map($this->rooms->ofArea(...), array_values(array_filter($areas, static fn (Area $area): bool => $area->site() === $site)))),
                $administeredSites,
                $openedSites,
            ), $sites), $hasSome)),
            'areas' => array_values(array_filter(array_map(fn (Area $area): array => $describe($area, $this->rooms->ofArea($area), $administeredAreas, $openedAreas), $areas), $hasSome)),
            'bookableRooms' => array_map(
                static fn (Room $room): array => ['id' => $room->id(), 'name' => $room->name()],
                $this->rooms->findBy(['id' => $this->grants->placesOf($user, Grant::RoomBooking)]),
            ),
        ];
    }
}
