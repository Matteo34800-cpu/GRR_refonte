import type { HistoryEntry } from './api';

/** Icône de chaque action de l'historique, sur un fond de couleur. */
export const HISTORY_ICONS: Record<NonNullable<HistoryEntry['action']>, { name: string; color: string }> = {
  created: { name: 'plus', color: 'green' },
  changed: { name: 'edit', color: 'orange' },
  moderated: { name: 'check', color: 'purple' },
  participation: { name: 'id-badge', color: 'blue' },
  deleted: { name: 'trash', color: 'red' },
  moved: { name: 'bars', color: 'orange' },
  borrowing: { name: 'key', color: 'orange' },
  mailSent: { name: 'envelope', color: 'green' },
  exchanged: { name: 'exchange', color: 'orange' },
};

/** À qui un mail de l'historique a été envoyé. */
export const HISTORY_RECIPIENTS: Record<NonNullable<HistoryEntry['recipient']>, string> = {
  administrator: 'mail_desc_dest_adm',
  beneficiary: 'mail_desc_dest_beneficiaire',
  manager: 'mail_desc_dest_gestionnaire',
};
