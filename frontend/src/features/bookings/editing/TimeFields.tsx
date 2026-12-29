import { useI18n } from '../../../shared/i18n/i18n';
import type { AreaOptions, BookingFormData, BookingValues, DurationUnit, MomentInput, RoomOption } from './api';
import { Checkbox, Field } from './Field';
import type { FieldErrors } from './values';

interface Props {
  form: BookingFormData;
  area: AreaOptions;
  room: RoomOption;
  values: BookingValues;
  errors: FieldErrors;
  onChange: (changes: Partial<BookingValues>) => void;
}

/** Début de la réservation, puis durée ou fin selon le réglage de la ressource. */
export function TimeFields({ form, area, room, values, errors, onChange }: Props) {
  const { t } = useI18n();
  const { duration } = values;
  // Une réservation existante peut utiliser une unité qui n'est plus proposée
  const units = area.durationUnits.includes(duration.unit) ? area.durationUnits : [...area.durationUnits, duration.unit];
  return (
    <div className="mt-3">
      <Field label={t('date')} htmlFor="start_date" error={errors.start_date ?? errors.start_time}>
        <MomentFields name="start" moment={values.start} periods={area.periods} form={form} onChange={(start) => onChange({ start, ...followStart(values, start) })} />
      </Field>
      {room.asksDuration ? (
        <Field label={t('duration')} htmlFor="duree">
          <div className="input-group input-group-sm w-auto">
            <input
              className="form-control duration-count"
              id="duree"
              type="number"
              min={1}
              step="any"
              value={duration.count || ''}
              onChange={(event) => onChange({ duration: { ...duration, count: Number(event.target.value) } })}
            />
            <select
              className="form-select"
              aria-label={t('duration')}
              value={duration.unit}
              onChange={(event) => onChange({ duration: { ...duration, unit: event.target.value as DurationUnit } })}
            >
              {units.map((unit) => (
                <option key={unit} value={unit}>
                  {t(unit)}
                </option>
              ))}
            </select>
          </div>
          <Checkbox
            id="all_day"
            label={
              <>
                {t('all_day')}
                {area.periods === null && (
                  <span className="text-muted small">
                    {' '}
                    ({area.opening} - {area.closing})
                  </span>
                )}
              </>
            }
            checked={values.isAllDay}
            onChange={(isAllDay) => onChange({ isAllDay })}
          />
        </Field>
      ) : (
        <Field label={t('fin_reservation')} htmlFor="end_date" error={errors.end_date ?? errors.end_time}>
          <MomentFields name="end" moment={values.end} periods={area.periods} form={form} onChange={(end) => onChange({ end })} />
        </Field>
      )}
    </div>
  );
}

/** Quand on change le jour de début, une fin prévue le même jour suit. */
function followStart(values: BookingValues, start: MomentInput): Partial<BookingValues> {
  return values.end.date === values.start.date ? { end: { ...values.end, date: start.date } } : {};
}

interface MomentFieldsProps {
  name: 'start' | 'end';
  moment: MomentInput;
  periods: string[] | null;
  form: BookingFormData;
  onChange: (moment: MomentInput) => void;
}

function MomentFields({ name, moment, periods, form, onChange }: MomentFieldsProps) {
  const { t } = useI18n();
  const label = t(name === 'start' ? 'date' : 'fin_reservation');
  return (
    <>
      <input
        id={`${name}_date`}
        type="date"
        className="form-control"
        min={form.firstDay}
        max={form.lastDay}
        value={moment.date}
        onChange={(event) => onChange({ ...moment, date: event.target.value })}
      />
      {periods ? (
        <div className="input-group input-group-sm w-auto">
          <label className="input-group-text" htmlFor={`${name}_period`}>
            {t('period')}
          </label>
          <select
            className="form-select"
            id={`${name}_period`}
            value={moment.period}
            onChange={(event) => onChange({ ...moment, period: Number(event.target.value) })}
          >
            {periods.map((period, index) => (
              <option key={index} value={index}>
                {period}
              </option>
            ))}
          </select>
        </div>
      ) : (
        <input
          id={`${name}_time`}
          type="time"
          className="form-control booking-time"
          aria-label={label}
          value={moment.time ?? ''}
          onChange={(event) => onChange({ ...moment, time: event.target.value })}
        />
      )}
    </>
  );
}
