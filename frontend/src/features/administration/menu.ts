import { useSuspenseQuery } from '@tanstack/react-query';

import { api } from '../../shared/api/client';

interface AdminMenu {
  /** Pages que cette personne peut ouvrir. */
  pages: string[];
  pendingAccountRequests: number;
  version: string;
}

export const useAdminMenu = () => useSuspenseQuery({ queryKey: ['admin', 'menu'], queryFn: () => api.get<AdminMenu>('/admin/menu') }).data;

/** Adresse d'une page de l'administration, la même que dans l'ancienne version. */
export const adminUrl = (page: string) => `/admin/admin.php?p=${page}`;

export interface MenuEntry {
  page: string;
  /** Clé de traduction : plus courte que le titre de la page quand la section le précise déjà. */
  label: string;
}

export interface MenuSection {
  label: string;
  icon: string;
  /** Groupes de pages, séparés par un trait. */
  groups: MenuEntry[][];
}

const entry = (page: string, label = page): MenuEntry => ({ page, label });

export const TOP_ENTRIES: (MenuEntry & { icon: string })[] = [
  { ...entry('admin_accueil'), icon: 'fa fa-tachometer-alt' },
  { ...entry('admin_page_generale', 'admin_menu_page_generale'), icon: 'fa fa-sliders-h' },
];

export const SECTIONS: MenuSection[] = [
  { label: 'admin_menu_structure', icon: 'fa fa-sitemap', groups: [[entry('admin_site'), entry('admin_room'), entry('admin_type'), entry('admin_overload')]] },
  {
    label: 'admin_menu_calendriers',
    icon: 'fa fa-calendar-alt',
    groups: [
      [
        entry('admin_calend_ignore', 'admin_menu_calend_ignore'),
        entry('admin_calend_feries', 'admin_menu_calend_feries'),
        entry('admin_calend_vacances', 'admin_menu_calend_vacances'),
        entry('admin_calend_jour_cycle1', 'admin_menu_calend_jour_cycle1'),
      ],
    ],
  },
  {
    label: 'admin_menu_user',
    icon: 'fa fa-users',
    groups: [[entry('admin_page_compte', 'admin_menu_page_compte')], [entry('admin_user'), entry('admin_user_demandes'), entry('admin_groupe')]],
  },
  {
    label: 'admin_menu_droits',
    icon: 'fa fa-user-lock',
    groups: [
      [
        entry('admin_admin_site'),
        entry('admin_access_site'),
        entry('admin_right_admin'),
        entry('admin_access_area'),
        entry('admin_right', 'admin_menu_right'),
        entry('admin_book_room', 'admin_menu_book_room'),
      ],
    ],
  },
  {
    label: 'admin_menu_resa',
    icon: 'fa fa-calendar-check',
    groups: [
      [entry('admin_page_reservation', 'admin_menu_page_reservation'), entry('admin_page_stat', 'admin_menu_page_stat')],
      [entry('admin_reservation_bloc', 'admin_menu_resa_bloc'), entry('admin_delete_entry', 'admin_menu_resa_suppr'), entry('admin_import')],
      [entry('admin_log_resa_liste')],
    ],
  },
  { label: 'admin_menu_mail', icon: 'fa fa-envelope', groups: [[entry('admin_mail_serveur'), entry('admin_email_manager'), entry('admin_mails')], [entry('admin_view_emails')]] },
  { label: 'admin_menu_apparence', icon: 'fa fa-palette', groups: [[entry('admin_couleurs'), entry('admin_page'), entry('admin_cgu')]] },
  {
    label: 'admin_menu_connexion_externe',
    icon: 'fa fa-key',
    groups: [
      [entry('admin_page_connexion', 'admin_menu_page_connexion')],
      [entry('admin_config_ldap'), entry('admin_config_sso'), entry('admin_config_imap'), entry('admin_corresp_statut')],
      [entry('admin_view_connexions')],
    ],
  },
  { label: 'admin_menu_systeme', icon: 'fa fa-server', groups: [[entry('admin_module'), entry('admin_application_interne'), entry('admin_infos'), entry('admin_nettoyage_bdd')]] },
];

/** Le menu d'une personne : ni section ni groupe vide. */
export function visibleSections(pages: string[]): MenuSection[] {
  return SECTIONS.map((section) => ({
    ...section,
    groups: section.groups.map((group) => group.filter(({ page }) => pages.includes(page))).filter((group) => group.length > 0),
  })).filter(({ groups }) => groups.length > 0);
}
