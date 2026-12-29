import { Link } from 'react-router';

import { dateParts, dayName, formatDate, weekday } from '../../../shared/date';
import { useI18n } from '../../../shared/i18n/i18n';
import { Icon } from '../../../shared/ui/Dropdown';
import { dayUrl, usePlanningAddress } from '../address';
import { useNavigation, usePlanning, type BookingListPlanning, type ListedBooking, type PlannedDay } from '../api';
import { ClosedIcon, DayBookings, FreePlace, NewBookingLink } from '../cells';
import { dayTypeClass, PlanningCaption, useCycleDayLabel } from '../PlanningCaption';
import { PlanningLayout } from '../PlanningLayout';
import { RoomCapacity, RoomStatus } from '../RoomHeading';
import { MonthTitle } from './MonthTitle';

/** Mois en forme de calendrier, pour une ressource ou pour toutes celles d'un domaine. */
export function MonthPage({ view }: { view: 'mois' | 'mois_all' }) {
  const { t, locale } = useI18n();
  const { selection, date: requestedDate, isPrinted } = usePlanningAddress();
  const planning = usePlanning('month', selection, requestedDate, view === 'mois_all');
  const { weekStart, displayedDays } = useNavigation(selection);
  const { area, date, firstDay } = planning;
  const room = view === 'mois' ? planning.rooms[0] : undefined;
  const columns = Array.from({ length: 7 }, (_, index) => (weekStart + index) % 7).filter((dayOfWeek) => displayedDays.includes(dayOfWeek));
  const urlOf = (day: string) => dayUrl(view, day, room ? { room: room.id } : { area: area.id });

  return (
    <PlanningLayout view={view} date={date} room={room?.id ?? null}>
      {(controls) => (
        <table className="mois table-bordered table-striped">
          <caption>
            <PlanningCaption
              controls={controls}
              url={urlOf(date)}
              previous={{ label: 'monthbefore', url: urlOf(planning.previous) }}
              next={{ label: 'monthafter', url: urlOf(planning.next) }}
              title={
                <>
                  {area.name} - {' '}
                  {room ? (
                    <>
                      {room.name} {room.description && `(${room.description})`} {!isPrinted && <RoomCapacity capacity={room.capacity} />}
                    </>
                  ) : (
                    t('all_areas')
                  )}
                  <br />
                  <MonthTitle month={firstDay} area={area.id} />{' '}
                  {!room && !isPrinted && (
                    <Link to={dayUrl('mois2_all', date, { area: area.id })} title={t('default_room_month_all_bis')}>
                      <Icon name="arrows-rotate" />
                    </Link>
                  )}
                </>
              }
            >
              {room && <RoomStatus room={room} />}
            </PlanningCaption>
          </caption>
          <thead>
            <tr>
              {columns.map((dayOfWeek) => (
                <th key={dayOfWeek} className="jour_sem">
                  {dayName(dayOfWeek, locale, 'weekday')}
                </th>
              ))}
            </tr>
          </thead>
          <tbody>
            {weeksOf(planning.days, columns).map((week, index) => (
              <tr key={index}>
                {week.map((day, column) =>
                  day === null ? (
                    <td key={column} className="cell_month_o" />
                  ) : (
                    <FreePlace key={column} place={{ date: day.date }}>
                      <DayHeading day={day} area={area.id} />
                      <DayBookings
                        bookings={bookingsOf(planning, day, !room)}
                        max={planning.maxBookingsPerDay}
                        date={day.date}
                        page={view}
                      />
                      {day.isClosed && (
                        <div className="empty_cell">
                          <ClosedIcon />
                        </div>
                      )}
                      {room && !isPrinted && room.days[planning.days.indexOf(day)]?.isBookable && (
                        <div className="empty_cell">
                          <NewBookingLink room={room.id} date={day.date} view={view} returnRoom={room.id} />
                        </div>
                      )}
                    </FreePlace>
                  ),
                )}
              </tr>
            ))}
          </tbody>
        </table>
      )}
    </PlanningLayout>
  );
}

function DayHeading({ day, area }: { day: PlannedDay; area: number }) {
  const { t, locale } = useI18n();
  const cycleDay = useCycleDayLabel()(day.cycleDay);
  return (
    <div className={`monthday ${dayTypeClass(day.dayType)}`}>
      <Link title={t('see_all_the_rooms_for_the_day')} to={dayUrl('jour', day.date, { area })}>
        {formatDate(day.date, locale, ['day'])}
        {cycleDay && <span className="tiny"> - {cycleDay}</span>}
      </Link>
    </div>
  );
}

/** Réservations de toutes les ressources mélangées, dans l'ordre des heures. */
function bookingsOf({ days, rooms }: BookingListPlanning, day: PlannedDay, showsRoom: boolean): (ListedBooking & { room?: string })[] {
  const index = days.indexOf(day);
  return rooms
    .flatMap((room) => (room.days[index]?.bookings ?? []).map((booking) => ({ ...booking, room: showsRoom ? room.name : undefined })))
    .sort((a, b) => a.start - b.start);
}

/** Range les jours du mois en semaines, complétées par des cases vides. */
function weeksOf(days: PlannedDay[], columns: number[]): (PlannedDay | null)[][] {
  const weeks: (PlannedDay | null)[][] = [];
  let previousColumn = columns.length;
  let previousDay = 0;
  for (const day of days) {
    const column = columns.indexOf(weekday(day.date));
    const { day: number } = dateParts(day.date);
    if (column <= previousColumn && (column < previousColumn || number - previousDay >= 7)) {
      weeks.push(columns.map(() => null));
    }
    weeks.at(-1)![column] = day;
    previousColumn = column;
    previousDay = number;
  }
  return weeks;
}
