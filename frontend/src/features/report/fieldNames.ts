import { useI18n } from '../../shared/i18n/i18n';
import type { FieldName, ReportForm } from './api';

const LABELS = { site: 'site', area: 'match_area', room: 'room', type: 'type', title: 'namebooker', description: 'match_descr', beneficiary: 'match_login' };
const GROUP_LABELS: Record<string, string> = { beneficiary: 'sum_by_creator', title: 'sum_by_descrip', type: 'type' };

/** Champs où chercher, et champs qui peuvent former les lignes du résumé. */
export function useFieldNames({ hasSites, customFields }: ReportForm) {
  const { t } = useI18n();
  const custom = customFields.map(({ id, name }) => ({ field: `custom${id}`, name }));
  const groups = [...Object.entries(GROUP_LABELS).map(([field, label]) => ({ field, name: t(label) })), ...custom];
  return {
    searchable: [
      ...Object.entries(LABELS)
        .filter(([field]) => field !== 'site' || hasSites)
        .map(([field, label]) => ({ field, name: t(label) })),
      ...custom,
    ],
    groups,
    nameOf: (field: FieldName) => groups.find((group) => group.field === field)?.name ?? '',
  };
}
