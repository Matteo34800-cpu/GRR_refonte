<?php

declare(strict_types=1);

namespace App\Access;

use App\Settings\Settings;
use App\Shared\Database\Tables;
use App\User\User;
use App\User\UserStatus;
use Doctrine\DBAL\Connection;
use Symfony\Component\Security\Core\Role\RoleHierarchyInterface;

final readonly class UserAccessLoader
{
    public function __construct(private Connection $connection, private Tables $tables, private Settings $settings, private RoleHierarchyInterface $roles)
    {
    }

    public function load(?User $user): UserAccess
    {
        if (null === $user || !$user->isActive()) {
            return new UserAccess(AccessLevel::Anonymous);
        }
        $status = $user->status();
        $login = $user->getUserIdentifier();
        $multisite = $this->settings->bool('module_multisite');

        return new UserAccess(
            baseLevel: match ($status) {
                UserStatus::Visitor => AccessLevel::Visitor,
                UserStatus::User, UserStatus::UserManager => AccessLevel::User,
                UserStatus::Administrator => AccessLevel::Administrator,
            },
            managesUsers: \in_array('ROLE_USER_MANAGER', $this->roles->getReachableRoleNames($user->getRoles()), true),
            administeredSites: $multisite ? $this->ids('j_useradmin_site', 'id_site', $login) : [],
            administeredAreas: $this->ids('j_useradmin_area', 'id_area', $login),
            managedRooms: $this->ids('j_user_room', 'id_room', $login),
            openedSites: $multisite ? [...$this->ids('j_user_site', 'id_site', $login), ...$this->sitesOfGroups($login)] : [],
            openedAreas: $this->ids('j_user_area', 'id_area', $login),
            openedBookings: $this->ids('j_userbook_room', 'id_room', $login),
        );
    }

    /** @return list<int> */
    private function ids(string $table, string $column, string $login): array
    {
        return $this->integers(\sprintf('SELECT DISTINCT %s FROM %s WHERE login = ?', $column, $this->tables->name($table)), $login);
    }

    /** @return list<int> */
    private function sitesOfGroups(string $login): array
    {
        return $this->integers(\sprintf(
            'SELECT DISTINCT gs.id_site FROM %s gs JOIN %s ug ON ug.idgroupes = gs.idgroupes WHERE ug.login = ?',
            $this->tables->name('j_group_site'),
            $this->tables->name('utilisateurs_groupes'),
        ), $login);
    }

    /** @return list<int> */
    private function integers(string $sql, string $login): array
    {
        return array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $this->connection->fetchFirstColumn($sql, [$login]));
    }
}
