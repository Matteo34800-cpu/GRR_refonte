import { useI18n } from '../../../shared/i18n/i18n';
import type { Choices } from '../form/fields';

/** À qui un type peut être proposé, par niveau de droits. */
export function useAvailabilityChoices(): Choices<number> {
  const { t } = useI18n();
  return [
    [2, t('all')],
    [3, t('gestionnaires_et_administrateurs')],
    [5, t('only_administrators')],
  ];
}
