import { useI18n } from '../../../shared/i18n/i18n';
import { SelectField } from '../form/fields';
import { useSettingsForm } from '../settings/useSettingsForm';
import { CycleLayout } from './CycleLayout';

interface Values {
  nombre_jours_Jours_Cycles: number;
  jour_debut_Jours_Cycles: number;
}

const LABELS = { nombre_jours_Jours_Cycles: 'nombre_jours_Jours_Cycles', jour_debut_Jours_Cycles: 'debut_Jours_Cycles' };
const MAX_LENGTH = 20;

const upTo = (last: number) => Array.from({ length: last }, (_, index) => [index + 1, String(index + 1)] as const);

export function CycleSettingsPage() {
  const { t } = useI18n();
  const form = useSettingsForm<Values>('admin_calend_jour_cycle1', LABELS);
  const length = form.field('nombre_jours_Jours_Cycles');
  return (
    <form onSubmit={form.submit}>
      <CycleLayout
        tab={1}
        footer={
          <button type="submit" className="btn btn-primary" disabled={form.isSaving}>
            <i className="fas fa-save" /> {t('save')}
          </button>
        }
      >
        <h5>
          <i className="fas fa-redo" /> {t('titre_config_Jours_Cycles')}
        </h5>
        <p className="text-muted">{t('explication_Jours_Cycles1')}</p>
        <p className="text-muted">{t('explication_Jours_Cycles2')}</p>
        <SelectField
          {...length}
          isLight
          columns={[6, 3]}
          choices={upTo(MAX_LENGTH)}
          onChange={(value) => form.change({ nombre_jours_Jours_Cycles: value, ...(form.values.jour_debut_Jours_Cycles > value ? { jour_debut_Jours_Cycles: 1 } : {}) })}
        />
        <SelectField {...form.field('jour_debut_Jours_Cycles')} isLight columns={[6, 3]} choices={upTo(length.value)} />
      </CycleLayout>
    </form>
  );
}
