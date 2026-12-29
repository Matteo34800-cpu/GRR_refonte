<?php

declare(strict_types=1);

namespace App\Administration;

use App\Access\AccessLevel;
use App\Access\UserAccess;
use App\Settings\Settings;

/**
 * Pages de l'administration, nommées comme dans l'ancienne version (« admin.php?p=… »), et droit d'ouvrir chacune.
 * Le menu et les contrôleurs s'appuient tous sur cette liste.
 */
enum AdminPage: string implements OpensAdminPage
{
    case Dashboard = 'admin_accueil';
    case GeneralSettings = 'admin_page_generale';
    case Sites = 'admin_site';
    case Rooms = 'admin_room';
    case Room = 'admin_edit_ressource';
    case BookingTypes = 'admin_type';
    case CustomFields = 'admin_overload';
    case ClosedDays = 'admin_calend_ignore';
    case PublicHolidays = 'admin_calend_feries';
    case SchoolHolidays = 'admin_calend_vacances';
    case CycleDays = 'admin_calend_jour_cycle1';
    case AccountSettings = 'admin_page_compte';
    case Users = 'admin_user';
    case AccountRequests = 'admin_user_demandes';
    case Groups = 'admin_groupe';
    case SiteAdministrators = 'admin_admin_site';
    case SiteAccess = 'admin_access_site';
    case AreaAdministrators = 'admin_right_admin';
    case AreaAccess = 'admin_access_area';
    case RoomManagers = 'admin_right';
    case BookingLists = 'admin_book_room';
    case BookingSettings = 'admin_page_reservation';
    case SearchSettings = 'admin_page_stat';
    case BulkBooking = 'admin_reservation_bloc';
    case BulkDeletion = 'admin_delete_entry';
    case Import = 'admin_import';
    case BookingLog = 'admin_log_resa_liste';
    case MailServer = 'admin_mail_serveur';
    case MailRecipients = 'admin_email_manager';
    case MailTemplates = 'admin_mails';
    case MailLog = 'admin_view_emails';
    case Colors = 'admin_couleurs';
    case CustomLinks = 'admin_page';
    case Terms = 'admin_cgu';
    case LoginSettings = 'admin_page_connexion';
    case Ldap = 'admin_config_ldap';
    case SingleSignOn = 'admin_config_sso';
    case Imap = 'admin_config_imap';
    case StatusMapping = 'admin_corresp_statut';
    case AccountPurge = 'admin_purge_accounts';
    case ConnectionLog = 'admin_view_connexions';
    case Modules = 'admin_module';
    case InternalApplications = 'admin_application_interne';
    case Information = 'admin_infos';
    case DatabaseCleaning = 'admin_nettoyage_bdd';

    public function page(): self
    {
        return $this;
    }

    public function isOpenTo(UserAccess $access, Settings $settings): bool
    {
        $level = $access->highestLevel();
        $managesUsers = $access->managesUsers || AccessLevel::Administrator === $level;

        return match ($this) {
            self::Dashboard => $access->canAdministrate(),
            self::Rooms, self::CustomFields, self::AreaAccess, self::RoomManagers, self::BookingLists,
            self::BookingSettings, self::BulkBooking, self::BulkDeletion, self::MailRecipients => $level->atLeast(AccessLevel::AreaAdministrator),
            self::Room => $level->atLeast($settings->int('acces_config') ?: AccessLevel::RoomManager->value),
            self::StatusMapping => $level->atLeast(AccessLevel::SiteAdministrator) && $settings->bool('sso_ac_corr_profil_statut'),
            self::Users, self::Groups, self::ConnectionLog => $managesUsers,
            self::AccountRequests => $managesUsers && $settings->bool('fct_crea_cpt'),
            // Sans connexion externe, il n'y a rien à purger
            self::AccountPurge => $managesUsers && ('' !== $settings->string('ldap_statut') || '' !== $settings->string('sso_statut') || !\in_array($settings->string('imap_statut'), ['', 'no_imap'], true)),
            self::Sites, self::SiteAdministrators, self::SiteAccess => AccessLevel::Administrator === $level && $settings->bool('module_multisite'),
            self::CycleDays => AccessLevel::Administrator === $level && $settings->bool('jours_cycles_actif'),
            default => AccessLevel::Administrator === $level,
        };
    }
}
