import { useI18n } from '../../../shared/i18n/i18n';
import type { Choices } from '../form/fields';

const LABELS: Record<string, string> = {
  visiteur: 'statut_visitor',
  utilisateur: 'statut_user',
  gestionnaire_utilisateur: 'statut_user_administrator',
  administrateur: 'statut_administrator',
};

/** Statuts proposés, avec leur nom. */
export function useStatusChoices(statuses: string[]): Choices<string> {
  const { t } = useI18n();
  return statuses.map((status) => [status, t(LABELS[status] ?? status)]);
}

/** Statuts donnés à ceux qui se connectent pour la première fois. */
export const IMPORTED_STATUSES = ['visiteur', 'utilisateur'];
