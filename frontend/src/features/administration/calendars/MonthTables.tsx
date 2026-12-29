import type { ReactNode } from 'react';

import { capitalize, dayName, formatDate, isoWeek, monthsBetween, weeksOfMonth, type CalendarDate } from '../../../shared/date';
import { useI18n } from '../../../shared/i18n/i18n';
import { WEEK_START, WEEKDAYS } from './week';

interface Props {
  firstDay: CalendarDate;
  lastDay: CalendarDate;
  /** Case d'un jour de la période. */
  renderDay: (day: CalendarDate) => ReactNode;
}

/** Tous les mois d'une période, trois par ligne. */
export function MonthTables({ firstDay, lastDay, renderDay }: Props) {
  const { locale } = useI18n();
  return (
    <div className="row">
      {monthsBetween(firstDay, lastDay).map((month) => (
        <div key={month} className="col-md-6 col-xl-4 mb-3">
          <table className="table table-bordered table-sm text-center mb-0 calendrier-cycle">
            <thead>
              <tr>
                <th colSpan={8} className="bg-light">
                  {capitalize(formatDate(month, locale, ['month', 'year']))}
                </th>
              </tr>
              <tr>
                <th className="text-muted small" />
                {WEEKDAYS.map((day) => (
                  <th key={day} className="small" title={dayName(day, locale, 'weekday')}>
                    {dayName(day, locale, 'weekday').charAt(0).toUpperCase()}
                  </th>
                ))}
              </tr>
            </thead>
            <tbody>
              {weeksOfMonth(month, WEEK_START).map((week) => (
                <tr key={week.find(Boolean)}>
                  <td className="text-muted small align-middle">S{weekNumber(week)}</td>
                  {week.map((day, index) => (day && day >= firstDay && day <= lastDay ? renderDay(day) : <td key={index} />))}
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      ))}
    </div>
  );
}

const weekNumber = (week: (CalendarDate | null)[]) => String(isoWeek(week.find((day) => day !== null) ?? '')).padStart(2, '0');
