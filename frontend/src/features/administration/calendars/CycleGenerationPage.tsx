import { useState } from 'react';

import { api } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import { ConfirmationDialog } from '../form/ConfirmationDialog';
import { useSave } from '../form/useSave';
import { CycleLayout } from './CycleLayout';
import { DayCheckbox } from './DayCheckbox';
import { MonthTables } from './MonthTables';
import { useCheckedDays } from './useCheckedDays';
import { useCycle } from './useCycle';
import { WeekdayShortcuts } from './WeekdayShortcuts';

/** Numérote d'un coup tous les jours cochés. */
export function CycleGenerationPage() {
  const { t } = useI18n();
  const { firstDay, lastDay, length, firstNumber, days: named } = useCycle();
  const days = useCheckedDays(Object.keys(named));
  const [isConfirming, setIsConfirming] = useState(false);
  const generate = useSave(() => api.put('/admin/cycle-days', { days: days.list() }));
  return (
    <CycleLayout
      tab={2}
      footer={
        <button type="button" className="btn btn-warning" disabled={generate.isPending} onClick={() => setIsConfirming(true)}>
          <i className="fas fa-sync" /> {t('save')}
        </button>
      }
    >
      <p className="text-muted">{t('les_journees_cochees_sont_valides')}</p>
      <p className="mb-1">
        {t('nombre_jours_Jours_Cycles')}
        {t('deux_points')}
        <strong>{length}</strong>
      </p>
      <p>
        {t('debut_Jours_Cycles')}
        {t('deux_points')}
        <strong>{firstNumber}</strong>
      </p>
      <div className="callout callout-warning">
        <p className="mb-0">{t('admin_calend_jour_cycle_regeneration')}</p>
      </div>
      <WeekdayShortcuts days={days} firstDay={firstDay} lastDay={lastDay} />
      <MonthTables firstDay={firstDay} lastDay={lastDay} renderDay={(day) => <DayCheckbox key={day} day={day} days={days} />} />
      {isConfirming && (
        <ConfirmationDialog title={t('attention')} onConfirm={() => generate.mutate()} onClose={() => setIsConfirming(false)}>
          {t('admin_calend_jour_cycle_regeneration')}
        </ConfirmationDialog>
      )}
    </CycleLayout>
  );
}
