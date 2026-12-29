import type { ReactNode } from 'react';
import { Link } from 'react-router';

import { capitalize, formatDate, type CalendarDate } from '../../../shared/date';
import { useI18n } from '../../../shared/i18n/i18n';
import { dayUrl } from '../address';
import type { BookingList, PlannedDay } from '../api';
import { ClosedIcon, DayBookings, NewBookingLink } from '../cells';
import { dayTypeClass } from '../PlanningCaption';

const CYCLE_NAME_LENGTH = 5;

interface Props {
  list: BookingList;
  /** Premier jour du mois affiché : la liste peut en contenir plusieurs. */
  month: CalendarDate;
  caption: ReactNode;
  page: string;
  canBook: boolean;
  repeatsDays?: boolean;
}

/** Mois en tableau : une ligne par ressource, une colonne étroite par jour. */
export function MonthGrid({ list, month, caption, page, canBook, repeatsDays = false }: Props) {
  const { t } = useI18n();
  const columns = list.days.map((day, index) => ({ day, index })).filter(({ day }) => day.date.startsWith(month.slice(0, 7)));
  const days = columns.map(({ day }) => <DayHeading key={day.date} day={day} area={list.area.id} />);

  // La feuille de style ne présente pas de la même façon le mois et l'année
  const RoomsHeading = repeatsDays ? 'th' : 'td';

  return (
    <table className="mois floatthead table-bordered table-striped">
      <caption>{caption}</caption>
      <thead>
        <tr>
          <RoomsHeading className="cell_hours">{t('rooms')}</RoomsHeading>
          {days}
        </tr>
      </thead>
      <tbody>
        {list.rooms.map((room) => (
          <tr key={room.id}>
            <th>
              <Link to={dayUrl('mois', month, { room: room.id })} title={t('see_month_for_this_room')}>
                {room.name}
              </Link>
            </th>
            {columns.map(({ day, index }) => {
              const { bookings, isBookable } = room.days[index]!;
              return (
                <td key={day.date}>
                  <DayBookings compact bookings={bookings} max={list.maxBookingsPerDay} date={day.date} page={page} />
                  {(day.isClosed || (isBookable && canBook)) && (
                    <div className="empty_cell">
                      {day.isClosed ? <ClosedIcon /> : <NewBookingLink room={room.id} date={day.date} view="mois2_all" returnRoom={null} />}
                    </div>
                  )}
                </td>
              );
            })}
          </tr>
        ))}
      </tbody>
      {repeatsDays && (
        <tfoot>
          <tr>
            <th className="cell_hours" />
            {days}
          </tr>
        </tfoot>
      )}
    </table>
  );
}

function DayHeading({ day, area }: { day: PlannedDay; area: number }) {
  const { t, locale } = useI18n();
  return (
    <td className={`cell_hours ${dayTypeClass(day.dayType)}`}>
      <Link title={t('see_all_the_rooms_for_the_day')} to={dayUrl('jour', day.date, { area })}>
        {capitalize(formatDate(day.date, locale, ['shortWeekday', 'day']))}
      </Link>
      {day.cycleDay && (
        <>
          <br />
          <i>{shortCycleDay(day.cycleDay, t('rep_type_6'))}</i>
        </>
      )}
    </td>
  );
}

function shortCycleDay(cycleDay: string, label: string): string {
  if (/^\d+$/.test(cycleDay)) {
    return label.charAt(0).toUpperCase() + cycleDay;
  }
  return cycleDay.length > CYCLE_NAME_LENGTH ? `${cycleDay.slice(0, 3)}..` : cycleDay;
}
