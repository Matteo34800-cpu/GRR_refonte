import type { ReactNode } from 'react';

import { AreaTypesPage } from './booking-types/AreaTypesPage';
import { BookingTypeFormPage } from './booking-types/BookingTypeFormPage';
import { BookingTypesPage } from './booking-types/BookingTypesPage';
import { CustomFieldsPage } from './custom-fields/CustomFieldsPage';
import { DashboardPage } from './dashboard/DashboardPage';
import { AreaFormPage } from './resources/AreaFormPage';
import { DeletionPage } from './resources/DeletionPage';
import { ResourcesPage } from './resources/ResourcesPage';
import { RoomFormPage } from './resources/RoomFormPage';
import { SitesPage } from './resources/SitesPage';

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
  admin_site: { title: 'admin_site', element: <SitesPage /> },
  admin_room: { title: 'admin_room', element: <ResourcesPage /> },
  admin_edit_domaine: { title: 'admin_room', element: <AreaFormPage />, menuPage: 'admin_room' },
  admin_edit_ressource: { title: 'admin_room', element: <RoomFormPage />, menuPage: 'admin_room', hasOwnRight: true },
  admin_room_del: { title: 'admin_room', element: <DeletionPage />, menuPage: 'admin_room' },
  admin_type_area: { title: 'admin_type', element: <AreaTypesPage />, menuPage: 'admin_room' },
  admin_type: { title: 'admin_type', element: <BookingTypesPage /> },
  admin_type_modify: { title: 'admin_type', element: <BookingTypeFormPage />, menuPage: 'admin_type' },
  admin_overload: { title: 'admin_overload', element: <CustomFieldsPage /> },
};
