import { Link } from 'react-router';

import { dayName, longDate } from '../../shared/date';
import { useI18n } from '../../shared/i18n/i18n';
import type { BookingDetails, DeletionScope, Series } from './api';
import { Row } from './BookingSheet';
import { useBookingFormat } from './format';
import { rules, weeksIntervalLabel } from './repetition';

interface Props {
  series: Series;
  booking: BookingDetails;
  editUrl: string;
  onDelete: (scope: DeletionScope, label: string) => void;
}

/** Répétition à laquelle appartient la réservation, et actions sur toute la série. */
export function SeriesSection({ series, booking: { usesPeriods, can }, editUrl, onDelete }: Props) {
  const { t } = useI18n();
  return (
    <fieldset>
      <legend style={{ fontWeight: 'bold' }}>{t('periodicite_associe')}</legend>
      <table>
        <tbody>
          <SeriesRows series={series} usesPeriods={usesPeriods} />
          {can.change && (
            <Line>
              <Link
                className="btn btn-primary"
                to={editUrl}
                onClick={(event) => {
                  if (!window.confirm(`${t('confirmdel')}\n${t('alterseries')}`)) {
                    event.preventDefault();
                  }
                }}
              >
                {t('editseries')}
              </Link>
            </Line>
          )}
          {can.change &&
            ([['following', 'deleteseriesposterieure'], ['series', 'deleteseries']] as const).map(([scope, label]) => (
              <Line key={scope}>
                <button type="button" className="btn btn-danger" onClick={() => onDelete(scope, label)}>
                  {t(label)}
                </button>
              </Line>
            ))}
        </tbody>
      </table>
    </fieldset>
  );
}

/** Règle de répétition, à placer dans un tableau. */
export function SeriesRows({ series, usesPeriods }: { series: Series; usesPeriods: boolean }) {
  const { t, locale } = useI18n();
  const format = useBookingFormat();
  const { rule, weeksInterval, weekdays, cycleDay } = series;
  return (
    <>
      <Row label={t('rep_type')} hasColon>
        {t(rule === rules.weekly ? weeksIntervalLabel(weeksInterval) : `rep_type_${rule ?? 0}`)}
      </Row>
      {weekdays.length > 0 && (
        <Row label={t(weekdays.length > 1 ? 'rep_rep_days' : 'rep_rep_day')} hasColon>
          {weekdays.map((day) => dayName(day, locale, 'weekday')).join(', ')}
        </Row>
      )}
      {cycleDay !== null && (
        <Row label={t('rep_rep_day')} hasColon>
          {t('jour_cycle')} {cycleDay}
        </Row>
      )}
      <Row label={t('date')}>{format.moment(series.start, usesPeriods)}</Row>
      <Row label={t('duration')}>{format.duration(series.duration)}</Row>
      <Row label={t('rep_end_date')} hasColon>
        {longDate(series.lastDay, locale)}
      </Row>
      {series.skipsPublicHolidays && <Line>{t('rep_hors_feries')}</Line>}
      {series.skipsSchoolHolidays && <Line>{t('rep_hors_vacances')}</Line>}
    </>
  );
}

function Line({ children }: { children: React.ReactNode }) {
  return (
    <tr>
      <td colSpan={2}>{children}</td>
    </tr>
  );
}
