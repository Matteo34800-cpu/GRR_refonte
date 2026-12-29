import { useI18n } from '../../../shared/i18n/i18n';
import { Select } from '../form/fields';
import type { Form } from '../form/useForm';
import type { HoursKind, Operation } from './operation';

/** Horaire appliqué à chaque journée : des heures, des créneaux intitulés, ou rien à choisir pour la journée entière. */
export function HoursFields({ kind, periods, form: { bind, values, change } }: { kind: HoursKind; periods: string[]; form: Form<Operation> }) {
  const { t } = useI18n();
  if (kind === 'day') {
    return <div className="callout callout-info py-2">{t('admin_reservation_bloc_journee_entiere')}</div>;
  }
  const choices = periods.map((name, index) => [index, name] as const);
  return (
    <div className="form-row">
      <div className="form-group col-sm-6">
        <label htmlFor="p_debut">{t('admin_reservation_bloc_debut')}</label>
        {kind === 'periods' ? (
          <Select id="p_debut" choices={choices} {...bind('firstPeriod')} />
        ) : (
          <input type="time" id="p_debut" className="form-control" required value={values.startTime} onChange={(event) => change({ startTime: event.target.value })} />
        )}
      </div>
      <div className="form-group col-sm-6">
        <label htmlFor="p_fin">{t('admin_reservation_bloc_fin')}</label>
        {kind === 'periods' ? (
          <Select id="p_fin" choices={choices} {...bind('lastPeriod')} />
        ) : (
          <input type="time" id="p_fin" className="form-control" required value={values.endTime} onChange={(event) => change({ endTime: event.target.value })} />
        )}
      </div>
    </div>
  );
}
