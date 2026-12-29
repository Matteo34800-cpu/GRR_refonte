import { Link } from 'react-router';

import { useI18n } from '../../../shared/i18n/i18n';
import { dayUrl, usePlanningAddress } from '../address';
import { usePlanning, type BookingListPlanning } from '../api';
import { ClosedIcon, DayBookings, FreePlace, NewBookingLink } from '../cells';
import { dayTypeClass, PlanningCaption, useCycleDayLabel } from '../PlanningCaption';
import { PlanningLayout } from '../PlanningLayout';
import { RoomLinks } from '../RoomHeading';
import { shortDate, useWeekLabel } from './weekLabel';

/** Semaine de toutes les ressources d'un domaine : une ligne par ressource, une colonne par jour. */
export function AreaWeekPage() {
  const { t, locale } = useI18n();
  const { selection, date: requestedDate, isPrinted } = usePlanningAddress();
  const planning = usePlanning('week', selection, requestedDate);
  const { area, date, days, rooms } = planning;
  const weekLabel = useWeekLabel();
  const cycleDayLabel = useCycleDayLabel();
  const urlOf = (day: string) => dayUrl('semaine_all', day, { area: area.id });

  return (
    <PlanningLayout view="semaine_all" date={date} room={null}>
      {(controls) => (
        <table className="semaine table-bordered table-striped">
          <caption>
            <PlanningCaption
              controls={controls}
              url={urlOf(date)}
              previous={{ label: 'weekbefore', url: urlOf(planning.previous) }}
              next={{ label: 'weekafter', url: urlOf(planning.next) }}
              title={
                <>
                  {area.name} - {t('all_areas')}
                  <br />
                  {weekLabel(planning.firstDay, planning.lastDay)}
                </>
              }
            />
          </caption>
          <thead>
            <tr>
              <th className="jour_sem">{t('rooms')}</th>
              {days.map((day) => (
                <th key={day.date} className={`jour_sem ${dayTypeClass(day.dayType)}`}>
                  <Link to={dayUrl('jour', day.date, { area: area.id })}>
                    {shortDate(day.date, locale)}
                    {day.cycleDay && (
                      <>
                        <br />
                        {cycleDayLabel(day.cycleDay)}
                      </>
                    )}
                  </Link>
                </th>
              ))}
            </tr>
          </thead>
          <tbody>
            {rooms.map((room, index) => (
              <tr key={room.id}>
                <td className={index % 2 ? 'cell_hours' : 'cell_hours2'}>
                  <RoomName room={room} date={date} isPrinted={isPrinted} />
                </td>
                {room.days.map(({ bookings, isBookable }, column) => {
                  const day = days[column]!;
                  const emptyClass = room.isAvailable ? 'empty_cell' : 'avertissement';
                  return (
                    <FreePlace key={day.date} place={{ room: room.id, date: day.date }} className={bookings.length > 0 ? '' : emptyClass}>
                      <DayBookings bookings={bookings} date={day.date} page="semaine_all" />
                      {(day.isClosed || (isBookable && !isPrinted)) && (
                        <div className="empty_cell">
                          {day.isClosed ? <ClosedIcon /> : <NewBookingLink room={room.id} date={day.date} view="semaine_all" returnRoom={null} />}
                        </div>
                      )}
                    </FreePlace>
                  );
                })}
              </tr>
            ))}
          </tbody>
        </table>
      )}
    </PlanningLayout>
  );
}

function RoomName({ room, date, isPrinted }: { room: BookingListPlanning['rooms'][number]; date: string; isPrinted: boolean }) {
  const { t } = useI18n();
  return (
    <>
      <Link to={dayUrl('semaine', date, { room: room.id })} title={t('see_week_for_this_room')}>
        {room.name}
      </Link>
      <br />
      {!isPrinted && room.capacity > 0 && (
        <>
          <span className="small">
            {room.capacity} {t(room.capacity > 1 ? 'number_max2' : 'number_max')}
          </span>
          <br />
        </>
      )}
      {!isPrinted && <RoomLinks room={room} />}
      {!room.isAvailable && (
        <>
          <br />
          <span className="texte_ress_tempo_indispo">{t('ressource_temporairement_indisponible')}</span>
        </>
      )}
    </>
  );
}
