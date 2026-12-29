import type { ReactNode } from 'react';

import { ColorsPage } from './appearance/ColorsPage';
import { CustomLinksPage } from './appearance/CustomLinksPage';
import { TermsPage } from './appearance/TermsPage';
import { APPLICATION_LABELS, ApplicationSettingsPage } from './applications/ApplicationSettingsPage';
import { AreaTypesPage } from './booking-types/AreaTypesPage';
import { BookingTypeFormPage } from './booking-types/BookingTypeFormPage';
import { BookingTypesPage } from './booking-types/BookingTypesPage';
import { BulkBookingPage } from './bulk/BulkBookingPage';
import { BulkDeletionPage } from './bulk/BulkDeletionPage';
import { CycleGenerationPage } from './calendars/CycleGenerationPage';
import { CycleNamesPage } from './calendars/CycleNamesPage';
import { CycleSettingsPage } from './calendars/CycleSettingsPage';
import { ClosedDaysPage, PublicHolidaysPage, SchoolHolidaysPage } from './calendars/DayCalendarPages';
import { CustomFieldsPage } from './custom-fields/CustomFieldsPage';
import { DashboardPage } from './dashboard/DashboardPage';
import { GrantPage } from './grants/GrantPage';
import { RoomManagersPage } from './grants/RoomManagersPage';
import { GroupFormPage } from './groups/GroupFormPage';
import { GroupsPage } from './groups/GroupsPage';
import { ImportPage } from './import/ImportPage';
import { BookingLogDetailPage } from './logs/BookingLogDetailPage';
import { BookingLogPage } from './logs/BookingLogPage';
import { ConnectionLogPage } from './logs/ConnectionLogPage';
import { MAIL_SERVER_LABELS, MailServerPage } from './mails/MailServerPage';
import { MailLogPage } from './mails/MailLogPage';
import { MailRecipientsPage } from './mails/MailRecipientsPage';
import { MailTemplatesPage } from './mails/MailTemplatesPage';
import { DatabasePage } from './maintenance/DatabasePage';
import { InformationPage } from './maintenance/InformationPage';
import { ModuleSettingsPage } from './modules/ModuleSettingsPage';
import { ModulesPage } from './modules/ModulesPage';
import { AccountPurgePage } from './external-login/AccountPurgePage';
import { LDAP_LABELS, LdapPage } from './external-login/LdapPage';
import { MAILBOX_LABELS, MailboxPage } from './external-login/MailboxPage';
import { SingleSignOnPage, SSO_LABELS } from './external-login/SingleSignOnPage';
import { StatusMappingsPage } from './external-login/StatusMappingsPage';
import { AreaFormPage } from './resources/AreaFormPage';
import { DeletionPage } from './resources/DeletionPage';
import { ResourcesPage } from './resources/ResourcesPage';
import { RoomFormPage } from './resources/RoomFormPage';
import { SitesPage } from './resources/SitesPage';
import { ACCOUNT_LABELS, AccountSettingsPage } from './settings/AccountSettingsPage';
import { BOOKING_LABELS } from './settings/bookingSettings';
import { BookingSettingsPage } from './settings/BookingSettingsPage';
import { GENERAL_LABELS, GeneralSettingsPage } from './settings/GeneralSettingsPage';
import { LOGIN_LABELS, LoginSettingsPage } from './settings/LoginSettingsPage';
import { SEARCH_LABELS, SearchSettingsPage } from './settings/SearchSettingsPage';
import { searchableFields } from './settings/useSettingsForm';
import { AccountRequestsPage } from './users/AccountRequestsPage';
import { UserFormPage } from './users/UserFormPage';
import { UsersPage } from './users/UsersPage';

export interface AdminPageDefinition {
  /** Clé de traduction du titre. */
  title: string;
  subtitle?: string;
  element: ReactNode;
  /** Page du menu à mettre en évidence, pour celles qui n'y figurent pas. */
  menuPage?: string;
  /** A son propre droit d'accès, différent de celui de menuPage. */
  hasOwnRight?: boolean;
  /** Champs proposés par la recherche du bandeau : identifiant et clé de traduction. */
  fields?: Record<string, string>;
}

/** Pages de l'administration. Pour en ajouter une : la déclarer ici, dans menu.ts et dans AdminPage.php. */
export const ADMIN_PAGES: Record<string, AdminPageDefinition> = {
  admin_accueil: { title: 'admin_accueil', subtitle: 'Administration', element: <DashboardPage /> },
  admin_page_generale: { title: 'admin_menu_page_generale', element: <GeneralSettingsPage />, fields: searchableFields(GENERAL_LABELS) },
  admin_site: { title: 'admin_site', element: <SitesPage /> },
  admin_room: { title: 'admin_room', element: <ResourcesPage /> },
  admin_edit_domaine: { title: 'admin_room', element: <AreaFormPage />, menuPage: 'admin_room' },
  admin_edit_ressource: { title: 'admin_room', element: <RoomFormPage />, menuPage: 'admin_room', hasOwnRight: true },
  admin_room_del: { title: 'admin_room', element: <DeletionPage />, menuPage: 'admin_room' },
  admin_type_area: { title: 'admin_type', element: <AreaTypesPage />, menuPage: 'admin_room' },
  admin_type: { title: 'admin_type', element: <BookingTypesPage /> },
  admin_type_modify: { title: 'admin_type', element: <BookingTypeFormPage />, menuPage: 'admin_type' },
  admin_overload: { title: 'admin_overload', element: <CustomFieldsPage /> },
  admin_calend_ignore: { title: 'calendrier_des_jours_hors_reservation', element: <ClosedDaysPage /> },
  admin_calend_feries: { title: 'admin_calend_feries', element: <PublicHolidaysPage /> },
  admin_calend_vacances: { title: 'admin_calend_vacances', element: <SchoolHolidaysPage /> },
  admin_calend_jour_cycle1: { title: 'admin_calend_jour_cycle_titre', element: <CycleSettingsPage /> },
  admin_calend_jour_cycle2: { title: 'admin_calend_jour_cycle_titre', element: <CycleGenerationPage />, menuPage: 'admin_calend_jour_cycle1' },
  admin_calend_jour_cycle3: { title: 'admin_calend_jour_cycle_titre', element: <CycleNamesPage />, menuPage: 'admin_calend_jour_cycle1' },
  admin_page_compte: { title: 'admin_menu_page_compte', element: <AccountSettingsPage />, fields: searchableFields(ACCOUNT_LABELS) },
  admin_user: { title: 'admin_user', element: <UsersPage /> },
  admin_user_modify: { title: 'admin_user', element: <UserFormPage />, menuPage: 'admin_user' },
  admin_user_demandes: { title: 'admin_user_demandes_titre', element: <AccountRequestsPage /> },
  admin_groupe: { title: 'admin_groupe', element: <GroupsPage /> },
  admin_groupe_edit: { title: 'admin_groupe', element: <GroupFormPage />, menuPage: 'admin_groupe' },
  admin_admin_site: {
    title: 'admin_admin_site',
    element: <GrantPage grant="site-administration" page="admin_admin_site" param="p_id_site" label="sites" explanation="admin_admin_site_explain" />,
  },
  admin_access_site: { title: 'admin_access_site', element: <GrantPage grant="site-access" page="admin_access_site" param="p_id_site" label="sites" /> },
  admin_right_admin: {
    title: 'admin_right_admin',
    element: <GrantPage grant="area-administration" page="admin_right_admin" param="p_id_area" label="areas" explanation="admin_right_admin_explain" />,
  },
  admin_access_area: { title: 'admin_access_area', element: <GrantPage grant="area-access" page="admin_access_area" param="p_id_area" label="areas" /> },
  admin_page_reservation: { title: 'admin_menu_resa', subtitle: 'admin_menu_page_reservation', element: <BookingSettingsPage />, fields: searchableFields(BOOKING_LABELS) },
  admin_page_stat: { title: 'admin_menu_page_stat', element: <SearchSettingsPage />, fields: searchableFields(SEARCH_LABELS) },
  admin_reservation_bloc: { title: 'admin_reservation_bloc', element: <BulkBookingPage /> },
  admin_delete_entry: { title: 'admin_delete_entry', element: <BulkDeletionPage /> },
  admin_import: { title: 'admin_import', element: <ImportPage /> },
  admin_page_connexion: { title: 'admin_menu_connexion_externe', subtitle: 'admin_titre_page_connexion', element: <LoginSettingsPage />, fields: searchableFields(LOGIN_LABELS) },
  admin_config_ldap: { title: 'admin_menu_connexion_externe', subtitle: 'admin_titre_config_ldap', element: <LdapPage />, fields: searchableFields(LDAP_LABELS) },
  admin_config_sso: { title: 'admin_menu_connexion_externe', subtitle: 'admin_titre_config_sso', element: <SingleSignOnPage />, fields: searchableFields(SSO_LABELS) },
  admin_config_imap: { title: 'admin_menu_connexion_externe', subtitle: 'admin_titre_config_imap', element: <MailboxPage />, fields: searchableFields(MAILBOX_LABELS) },
  admin_corresp_statut: { title: 'admin_menu_connexion_externe', subtitle: 'admin_titre_corresp_statut', element: <StatusMappingsPage /> },
  admin_log_resa_liste: { title: 'admin_log_resa_liste', element: <BookingLogPage /> },
  admin_log_resa: { title: 'admin_log_resa_liste', element: <BookingLogDetailPage />, menuPage: 'admin_log_resa_liste' },
  admin_view_connexions: { title: 'admin_view_connexions', element: <ConnectionLogPage /> },
  admin_mail_serveur: { title: 'admin_mail_serveur', element: <MailServerPage />, fields: searchableFields(MAIL_SERVER_LABELS) },
  admin_email_manager: { title: 'admin_email_manager', element: <MailRecipientsPage /> },
  admin_mails: { title: 'admin_mails', element: <MailTemplatesPage /> },
  admin_view_emails: { title: 'admin_view_emails', element: <MailLogPage /> },
  admin_application_interne: { title: 'admin_application_interne', element: <ApplicationSettingsPage />, fields: searchableFields(APPLICATION_LABELS) },
  admin_module: { title: 'admin_module', element: <ModulesPage /> },
  admin_module_config: { title: 'admin_module', element: <ModuleSettingsPage />, menuPage: 'admin_module' },
  admin_infos: { title: 'admin_infos', element: <InformationPage /> },
  admin_nettoyage_bdd: { title: 'admin_nettoyage_bdd', element: <DatabasePage /> },
  admin_purge_accounts: { title: 'admin_purge_accounts', element: <AccountPurgePage />, menuPage: 'admin_nettoyage_bdd', hasOwnRight: true },
  admin_couleurs: { title: 'admin_couleurs', element: <ColorsPage /> },
  admin_page: { title: 'admin_page', element: <CustomLinksPage /> },
  admin_cgu: { title: 'admin_cgu', element: <TermsPage /> },
  admin_right: { title: 'admin_right', element: <RoomManagersPage /> },
  admin_book_room: { title: 'admin_book_room', element: <GrantPage grant="room-booking" page="admin_book_room" param="p_id_room" label="rooms" /> },
};
