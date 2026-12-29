import { capitalize, dateParts, dayName, formatDate, isoWeek, longDate, monthsBetween, weeksOfMonth, type CalendarDate } from '../../../shared/date';
import { useI18n } from '../../../shared/i18n/i18n';
import type { CheckedDays } from './useCheckedDays';
import { WEEK_START, WEEKDAYS } from './week';

/** Mois d'une année, avec une case à cocher par jour. */
export function YearCalendar({ firstDay, lastDay, days }: { firstDay: CalendarDate; lastDay: CalendarDate; days: CheckedDays }) {
  const { locale } = useI18n();
  return (
    <div className="row">
      {monthsBetween(firstDay, lastDay).map((month) => (
        <div key={month} className="col-auto">
          <table className="table calendar2">
            <tbody>
              <tr>
                <td className="calendarHeader2" colSpan={8}>
                  {capitalize(formatDate(month, locale, ['month', 'year']))}
                </td>
              </tr>
              {weeksOfMonth(month, WEEK_START).map((week, line) => (
                <tr key={line}>
                  <td className="calendar2" style={{ verticalAlign: 'bottom' }}>
                    <b>S{String(isoWeek(week.find((day) => day !== null) ?? month)).padStart(2, '0')}</b>
                  </td>
                  {week.map((day, column) => (
                    <td key={column} className="calendar2" align="center" valign="top">
                      {line === 0 && <WeekdayInitial day={WEEKDAYS[column] ?? 0} />}
                      {day && day >= firstDay && day <= lastDay && (
                        <>
                          {dateParts(day).day}
                          <br />
                          <input type="checkbox" aria-label={longDate(day, locale)} checked={days.has(day)} onChange={() => days.toggle(day)} />
                        </>
                      )}
                    </td>
                  ))}
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      ))}
    </div>
  );
}

function WeekdayInitial({ day }: { day: number }) {
  const { locale } = useI18n();
  return (
    <>
      <b>{dayName(day, locale, 'weekday').charAt(0).toUpperCase()}</b>
      <br />
    </>
  );
}
