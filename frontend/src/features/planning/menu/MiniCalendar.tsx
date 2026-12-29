import { Link, useNavigate } from 'react-router';

import { addMonths, calendarDate, capitalize, dateParts, dayName, daysInMonth, formatDate, isoWeek, today, weekday, type CalendarDate } from '../../../shared/date';
import { useI18n } from '../../../shared/i18n/i18n';
import { Icon } from '../../../shared/ui/Dropdown';
import { dayUrl } from '../address';
import type { Navigation } from '../api';
import { isRoomView, type PlanningView } from '../views';

interface Props {
  view: PlanningView;
  date: CalendarDate;
  room: number | null;
  navigation: Navigation;
}

/** Un ou plusieurs mois, celui du jour affiché au milieu. */
export function MiniCalendars(props: Props) {
  const { date, navigation } = props;
  const before = Math.ceil(navigation.calendarCount / 2) - 1;

  return Array.from({ length: navigation.calendarCount }, (_, index) => {
    const offset = index - before;
    return (
      <div key={offset} className={navigation.menuPosition === 'top' ? 'col-lg-4 col-md-6 col-xs-12' : 'col-xs-12'}>
        <MonthCalendar {...props} month={addMonths(date, offset)} />
      </div>
    );
  });
}

function MonthCalendar({ view, date, room, navigation, month: firstDay }: Props & { month: CalendarDate }) {
  const { t, locale } = useI18n();
  const { area, weekStart, displayedDays } = navigation;
  const { year, month } = dateParts(firstDay);
  const target: Record<string, number> = room ? { room } : { area };
  // Depuis la semaine ou le mois d'une ressource, on reste sur cette ressource
  const staysOnRoom = room !== null && isRoomView(view);
  const periodTarget: Record<string, number> = staysOnRoom ? { room } : { area };
  const monthUrl = (date: CalendarDate) => dayUrl(staysOnRoom ? 'mois' : 'mois_all', date, periodTarget);
  const columns = Array.from({ length: 7 }, (_, index) => (weekStart + index) % 7);
  const isShown = (dayOfWeek: number) => displayedDays.includes(dayOfWeek);
  const lastDay = daysInMonth(year, month);
  const weeks: number[] = [];
  for (let first = 1 - ((weekday(firstDay) + 7 - weekStart) % 7); first <= lastDay; first += 7) {
    weeks.push(first);
  }

  return (
    <table className="calendar">
      <caption>
        <div className="btn-group">
          <MonthButton title="previous_year" to={monthUrl(addMonths(firstDay, -12))} icon="angles-left" />
          <MonthButton title="monthbefore" to={monthUrl(addMonths(firstDay, -1))} icon="angle-left" />
          <MonthButton title={staysOnRoom ? 'see_month_for_this_room' : 'see_all_the_rooms_for_the_month'} to={monthUrl(firstDay)}>
            {capitalize(formatDate(firstDay, locale, ['month', 'year']))}
          </MonthButton>
          <MonthButton title="monthafter" to={monthUrl(addMonths(firstDay, 1))} icon="angle-right" />
          <MonthButton title="following_year" to={monthUrl(addMonths(firstDay, 12))} icon="angles-right" />
        </div>
        <br />
        <NavigationButton title={t('gototoday')} to={dayUrl('jour', today(), target)}>
          {t('gototoday')}
        </NavigationButton>
      </caption>
      <thead>
        <tr>
          <td className="calendarcol1">{t('semaine')}</td>
          {columns.filter(isShown).map((dayOfWeek) => (
            <th key={dayOfWeek}>{capitalize(dayName(dayOfWeek, locale, 'shortWeekday'))}</th>
          ))}
        </tr>
      </thead>
      <tbody>
        {weeks.map((firstOfWeek, index) => {
          const weekDate = calendarDate(year, month, Math.min(1 + 7 * index, lastDay));
          return (
            <tr key={firstOfWeek}>
              <td className="calendarcol1">
                <Link className="cellcalendar" title={t(staysOnRoom ? 'see_week_for_this_room' : 'see_week_for_this_area')} to={dayUrl(staysOnRoom ? 'semaine' : 'semaine_all', weekDate, periodTarget)}>
                  {String(isoWeek(weekDate)).padStart(2, '0')}
                </Link>
              </td>
              {columns.map((dayOfWeek, column) => {
                const day = firstOfWeek + column;
                const cellDate = calendarDate(year, month, day);
                return (
                  isShown(dayOfWeek) && (
                    <td key={dayOfWeek}>
                      {day >= 1 && day <= lastDay && (
                        <Link
                          className="cellcalendar"
                          title={t(room ? 'see_day_for_this_room' : 'see_all_the_rooms_for_the_day')}
                          aria-current={cellDate === date ? 'date' : undefined}
                          to={dayUrl('jour', cellDate, target)}
                        >
                          {cellDate === date ? <span className="cal_current_day">{day}</span> : day}
                        </Link>
                      )}
                    </td>
                  )
                );
              })}
            </tr>
          );
        })}
      </tbody>
    </table>
  );
}

function MonthButton({ title, to, icon, children }: { title: string; to: string; icon?: string; children?: React.ReactNode }) {
  const { t } = useI18n();
  return (
    <NavigationButton title={t(title)} to={to}>
      {icon ? <Icon name={icon} /> : children}
    </NavigationButton>
  );
}

function NavigationButton({ title, to, children }: { title: string; to: string; children: React.ReactNode }) {
  const navigate = useNavigate();
  return (
    <button type="button" title={title} aria-label={title} className="btn btn-default btn-xs" onClick={() => void navigate(to)}>
      {children}
    </button>
  );
}
