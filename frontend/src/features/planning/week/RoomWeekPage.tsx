import { Link } from 'react-router';

import { useI18n } from '../../../shared/i18n/i18n';
import { RoomCard } from '../../rooms/RoomCard';
import { dayUrl, usePlanningAddress } from '../address';
import { usePlanning } from '../api';
import { dayTypeClass, PlanningCaption, useCycleDayLabel } from '../PlanningCaption';
import { PlanningLayout } from '../PlanningLayout';
import { RoomCapacity, RoomStatus } from '../RoomHeading';
import { SlotTable } from '../SlotTable';
import { shortDate, useWeekLabel } from './weekLabel';

/** Semaine d'une ressource, avec ses heures. */
export function RoomWeekPage() {
  const { t, locale } = useI18n();
  const { selection, date: requestedDate, isPrinted } = usePlanningAddress();
  const { room, area, date, slots, usesPeriods, days, ...week } = usePlanning('room-week', selection, requestedDate);
  const weekLabel = useWeekLabel();
  const cycleDayLabel = useCycleDayLabel();
  // La carte sous le planning montre déjà la description et le lien vers la fiche
  const showsCard = !isPrinted && room.canOpenSheet;
  const urlOf = (day: string) => dayUrl('semaine', day, { room: room.id });

  return (
    <PlanningLayout view="semaine" date={date} room={room.id}>
      {(controls) => (
        <>
          <SlotTable
            className="semaine"
            view="semaine"
            slots={slots}
            usesPeriods={usesPeriods}
            returnRoom={room.id}
            isPrinted={isPrinted}
            columns={days.map((day) => ({
              ...day,
              key: day.date,
              room: room.id,
              isAvailable: room.isAvailable,
              headingClass: dayTypeClass(day.dayType),
              heading: (
                <>
                  <Link title={t('see_all_the_rooms_for_the_day')} to={dayUrl('jour', day.date, { room: room.id })}>
                    {shortDate(day.date, locale)}
                  </Link>{' '}
                  {cycleDayLabel(day.cycleDay)}
                </>
              ),
            }))}
            caption={
              <PlanningCaption
                controls={controls}
                url={urlOf(date)}
                previous={{ label: 'weekbefore', url: urlOf(week.previous) }}
                next={{ label: 'weekafter', url: urlOf(week.next) }}
                title={
                  <>
                    {area.name} - {room.name} {!showsCard && room.description && `(${room.description})`}
                    <br />
                    {weekLabel(week.firstDay, week.lastDay)}
                  </>
                }
              >
                {room.capacity > 0 && (
                  <span className="small">
                    <RoomCapacity capacity={room.capacity} />
                  </span>
                )}
                <RoomStatus room={showsCard ? { ...room, commentHtml: '', canOpenSheet: false } : room} />
              </PlanningCaption>
            }
          />
          {showsCard && <RoomCard room={room.id} />}
        </>
      )}
    </PlanningLayout>
  );
}
