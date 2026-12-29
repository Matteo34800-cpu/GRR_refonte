<?php

declare(strict_types=1);

namespace App\Access;

use App\Administration\AdminPage;
use App\Administration\OpensAdminPage;
use App\User\UserStatus;

/**
 * Droits que l'administrateur donne sur un site, un domaine ou une ressource, à une personne ou à un groupe.
 * Pour en ajouter un : le déclarer ici, avec ses deux tables.
 */
enum Grant: string implements OpensAdminPage
{
    case SiteAdministration = 'site-administration';
    case SiteAccess = 'site-access';
    case AreaAdministration = 'area-administration';
    case AreaAccess = 'area-access';
    case RoomManagement = 'room-management';
    case RoomBooking = 'room-booking';

    public function page(): AdminPage
    {
        return match ($this) {
            self::SiteAdministration => AdminPage::SiteAdministrators,
            self::SiteAccess => AdminPage::SiteAccess,
            self::AreaAdministration => AdminPage::AreaAdministrators,
            self::AreaAccess => AdminPage::AreaAccess,
            self::RoomManagement => AdminPage::RoomManagers,
            self::RoomBooking => AdminPage::BookingLists,
        };
    }

    /** Droits de chaque personne : ceux donnés à elle (« idgroupes » nul), et une copie de ceux de ses groupes. */
    public function peopleTable(): string
    {
        return match ($this) {
            self::SiteAdministration => 'j_useradmin_site',
            self::SiteAccess => 'j_user_site',
            self::AreaAdministration => 'j_useradmin_area',
            self::AreaAccess => 'j_user_area',
            self::RoomManagement => 'j_user_room',
            self::RoomBooking => 'j_userbook_room',
        };
    }

    public function groupsTable(): string
    {
        return match ($this) {
            self::SiteAdministration => 'j_groupadmin_site',
            self::SiteAccess => 'j_group_site',
            self::AreaAdministration => 'j_groupadmin_area',
            self::AreaAccess => 'j_group_area',
            self::RoomManagement => 'j_groupadmin_room',
            self::RoomBooking => 'j_group_room',
        };
    }

    /** Colonne qui désigne le lieu dans les deux tables. */
    public function placeColumn(): string
    {
        return match ($this) {
            self::SiteAdministration, self::SiteAccess => 'id_site',
            self::AreaAdministration, self::AreaAccess => 'id_area',
            self::RoomManagement, self::RoomBooking => 'id_room',
        };
    }

    /** @return list<UserStatus> statuts qui peuvent recevoir ce droit ; un administrateur a déjà presque tous les autres */
    public function statuses(): array
    {
        return match ($this) {
            self::SiteAdministration, self::RoomManagement => [UserStatus::User, UserStatus::UserManager],
            self::AreaAdministration => [UserStatus::User, UserStatus::UserManager, UserStatus::Administrator],
            self::SiteAccess, self::AreaAccess, self::RoomBooking => [UserStatus::Visitor, UserStatus::User, UserStatus::UserManager],
        };
    }

    /** Donne un pouvoir sur les autres, et pas seulement un accès. */
    public function isPower(): bool
    {
        return \in_array($this, [self::SiteAdministration, self::AreaAdministration, self::RoomManagement], true);
    }

    /** @return list<self> */
    public static function powers(): array
    {
        return array_values(array_filter(self::cases(), static fn (self $grant): bool => $grant->isPower()));
    }
}
