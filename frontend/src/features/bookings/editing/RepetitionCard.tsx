import { useState, type ReactNode } from 'react';

import { dayName } from '../../../shared/date';
import { useI18n } from '../../../shared/i18n/i18n';
import { useBooking } from '../api';
import { rules, weeksIntervalLabel, type Repetition } from '../repetition';
import { SeriesRows } from '../SeriesSection';
import type { AreaOptions, BookingFormData, BookingValues, RoomOption } from './api';
import { Checkbox, FieldError } from './Field';
import type { FieldErrors } from './values';

const WEEKS = [1, 2, 3, 4, 5];
const RANKS = ['firstofmonth', 'secondofmonth', 'thirdofmonth', 'fouthofmonth', 'fiveofmonth', 'lastofmonth'];

interface Props {
  form: BookingFormData;
  area: AreaOptions;
  room: RoomOption;
  values: BookingValues;
  errors: FieldErrors;
  onChange: (changes: Partial<BookingValues>) => void;
}

/** Colonne de droite : répétition de la réservation, repliée tant qu'on ne s'en sert pas. */
export function RepetitionCard(props: Props) {
  const { t } = useI18n();
  const { form, room, values } = props;
  const [isOpen, setIsOpen] = useState(values.repetition !== null);
  if (form.isInSeries) {
    return (
      <Card header={<Title />}>
        <SeriesSummary bookingId={form.id!} usesPeriods={props.area.periods !== null} />
      </Card>
    );
  }
  if (room.maxSeriesDays === 0) {
    return null;
  }
  return (
    <Card
      header={
        <button
          type="button"
          className="repetition-toggle"
          aria-expanded={isOpen}
          title={t(isOpen ? 'click_here_for_series_close' : 'click_here_for_series_open')}
          onClick={() => setIsOpen(!isOpen)}
        >
          <Title />
          <i className={`fas fa-chevron-${isOpen ? 'up' : 'down'}`} aria-hidden="true" />
        </button>
      }
    >
      {isOpen && <RepetitionFields {...props} />}
    </Card>
  );
}

function Card({ header, children }: { header: ReactNode; children: ReactNode }) {
  return (
    <div className="col-sm-6 col-xs-12">
      <div className="card mb-3">
        <div className="card-header">{header}</div>
        {children && <div className="card-body">{children}</div>}
      </div>
    </div>
  );
}

function Title() {
  return (
    <h2 className="h5 mb-0">
      <i className="fas fa-repeat" aria-hidden="true" /> {useI18n().t('periodicite_titre')}
    </h2>
  );
}

function SeriesSummary({ bookingId, usesPeriods }: { bookingId: number; usesPeriods: boolean }) {
  const { t } = useI18n();
  const series = useBooking(bookingId).data?.series;
  return (
    <>
      <p>
        <b>{t('periodicite_associe')}</b>
      </p>
      {series && (
        <table>
          <tbody>
            <SeriesRows series={series} usesPeriods={usesPeriods} />
          </tbody>
        </table>
      )}
    </>
  );
}

function RepetitionFields({ form, area, room, values, errors, onChange }: Props) {
  const { t, locale } = useI18n();
  // Garde les choix faits quand on revient à « Aucune »
  const [draft, setDraft] = useState<Repetition>(
    values.repetition ?? {
      rule: rules.daily, weeksInterval: 1, weekdays: [], rank: 0, weekday: area.weekStart, cycleDay: 1,
      lastDay: values.start.date, skipsPublicHolidays: false, skipsSchoolHolidays: false,
    },
  );
  const rule = values.repetition?.rule ?? null;
  const weekdays = Array.from({ length: 7 }, (_, index) => (index + area.weekStart) % 7);

  function change(changes: Partial<Repetition>) {
    const changed = { ...draft, ...changes };
    setDraft(changed);
    onChange({ repetition: rule === null && changes.rule === undefined ? null : changed });
  }

  /** @param number numéro de la règle, qui donne aussi l'identifiant du bouton */
  const radio = (number: number, isChecked = rule === number) => (
    <input
      type="radio"
      name="rep_type"
      id={`rep_type${number}`}
      className="form-check-input"
      aria-label={t(`rep_type_${number}`)}
      checked={isChecked}
      onChange={() => change({ rule: number })}
    />
  );
  const simple = (number: number) => (
    <div className="form-check mb-2">
      {radio(number)}
      <label htmlFor={`rep_type${number}`} className="form-check-label">
        {t(`rep_type_${number}`)}
      </label>
    </div>
  );
  const monthlyRule = draft.rule === rules.monthlyByWeekday ? rules.monthlyByWeekday : rules.monthlyByDate;

  return (
    <>
      <p className="fw-bold mb-2">{t('rep_type')}</p>
      {form.mode !== 'changeSeries' && (
        <div className="form-check mb-2">
          <input type="radio" name="rep_type" id="rep_type0" className="form-check-input" checked={rule === null} onChange={() => onChange({ repetition: null })} />
          <label htmlFor="rep_type0" className="form-check-label">
            {t('rep_type_0')}
          </label>
        </div>
      )}
      {simple(rules.daily)}

      <div className="repetition-line">
        {radio(rules.weekly)}
        <select
          className="form-control form-control-sm w-auto"
          id="rep_num_weeks"
          aria-label={t('rep_type_2')}
          value={draft.weeksInterval}
          onChange={(event) => change({ rule: rules.weekly, weeksInterval: Number(event.target.value) })}
        >
          {WEEKS.map((weeks) => (
            <option key={weeks} value={weeks}>
              {t(weeksIntervalLabel(weeks))}
            </option>
          ))}
        </select>
      </div>
      {rule === rules.weekly && (
        <div className="ms-4 mb-2">
          <small className="fw-bold d-block mb-1">{t('rep_rep_day')}</small>
          {weekdays.map((day) => (
            <Checkbox
              key={day}
              id={`rep_day_${day}`}
              isInline
              label={dayName(day, locale, 'weekday')}
              checked={draft.weekdays.includes(day)}
              onChange={(isChecked) => change({ weekdays: isChecked ? [...draft.weekdays, day] : draft.weekdays.filter((other) => other !== day) })}
            />
          ))}
          <FieldError message={errors.rep_num_weeks} />
        </div>
      )}

      <div className="repetition-line">
        {radio(monthlyRule)}
        <select
          className="form-control form-control-sm w-auto"
          aria-label={t('rep_type_3')}
          value={monthlyRule}
          onChange={(event) => change({ rule: Number(event.target.value) })}
        >
          <option value={rules.monthlyByDate}>{t('rep_type_3')}</option>
          <option value={rules.monthlyByWeekday}>{t('rep_type_5')}</option>
        </select>
      </div>
      {simple(rules.yearly)}

      {form.cycleDayCount > 0 && simple(rules.cycleDay)}
      {form.cycleDayCount > 0 && rule === rules.cycleDay && (
        <div className="ms-4 mb-2">
          {Array.from({ length: form.cycleDayCount }, (_, index) => index + 1).map((day) => (
            <div key={day} className="form-check form-check-inline">
              <input
                type="radio"
                name="rep_jour_"
                id={`rep_jour_${day}`}
                className="form-check-input"
                checked={draft.cycleDay === day}
                onChange={() => change({ cycleDay: day })}
              />
              <label htmlFor={`rep_jour_${day}`} className="form-check-label">
                {t('rep_type_6')} {day}
              </label>
            </div>
          ))}
        </div>
      )}

      <div className="repetition-line">
        {radio(rules.monthlyByRank)}
        <label htmlFor="rep_type7" className="form-check-label me-2">
          {t('rep_type_7')}
        </label>
        <select
          className="form-control form-control-sm w-auto me-2"
          aria-label={`${t('rep_type_7')} (X)`}
          value={draft.rank}
          onChange={(event) => change({ rule: rules.monthlyByRank, rank: Number(event.target.value) })}
        >
          {RANKS.map((name, rank) => (
            <option key={name} value={rank}>
              {t(name)}
            </option>
          ))}
        </select>
        <select
          className="form-control form-control-sm w-auto me-2"
          aria-label={`${t('rep_type_7')} (Y)`}
          value={draft.weekday}
          onChange={(event) => change({ rule: rules.monthlyByRank, weekday: Number(event.target.value) })}
        >
          {weekdays.map((day) => (
            <option key={day} value={day}>
              {dayName(day, locale, 'weekday')}
            </option>
          ))}
        </select>
        <span>{t('ofmonth')}</span>
      </div>

      {(form.canSkipPublicHolidays || form.canSkipSchoolHolidays) && <hr className="my-2" />}
      {form.canSkipPublicHolidays && (
        <Checkbox
          id="rep_hors_feries"
          label={t('rep_hors_feries')}
          checked={draft.skipsPublicHolidays}
          onChange={(skipsPublicHolidays) => change({ skipsPublicHolidays })}
        />
      )}
      {form.canSkipSchoolHolidays && (
        <Checkbox
          id="rep_hors_vacances"
          label={t('rep_hors_vacances')}
          checked={draft.skipsSchoolHolidays}
          onChange={(skipsSchoolHolidays) => change({ skipsSchoolHolidays })}
        />
      )}

      <hr className="my-2" />
      <label htmlFor="rep_end_date" className="fw-bold d-block mb-1">
        {t('rep_end_date')}
      </label>
      <input
        id="rep_end_date"
        type="date"
        className="form-control"
        min={values.start.date}
        max={form.lastDay}
        value={draft.lastDay}
        onChange={(event) => change({ lastDay: event.target.value })}
      />
      <FieldError message={errors.rep_end_date} />
      {room.maxSeriesDays !== null && (
        <small className="form-text text-muted d-block">
          <i className="fas fa-info-circle" aria-hidden="true" /> {t('duree_max_periodicite_2')} {room.maxSeriesDays} {t('days')}
        </small>
      )}
    </>
  );
}
