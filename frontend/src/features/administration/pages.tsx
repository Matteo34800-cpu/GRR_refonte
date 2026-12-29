import type { ReactNode } from 'react';

import { DashboardPage } from './dashboard/DashboardPage';

export interface AdminPageDefinition {
  /** Clé de traduction du titre. */
  title: string;
  subtitle?: string;
  element: ReactNode;
  /** Page du menu à mettre en évidence, pour celles qui n'y figurent pas. */
  menuPage?: string;
  /** Champs proposés par la recherche du bandeau : identifiant et clé de traduction. */
  fields?: Record<string, string>;
}

/** Pages de l'administration. Pour en ajouter une : la déclarer ici, dans menu.ts et dans AdminPage.php. */
export const ADMIN_PAGES: Record<string, AdminPageDefinition> = {
  admin_accueil: { title: 'admin_accueil', subtitle: 'Administration', element: <DashboardPage /> },
};
