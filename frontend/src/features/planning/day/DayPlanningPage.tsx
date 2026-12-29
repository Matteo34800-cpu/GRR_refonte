import { capitalize, longDate } from '../../../shared/date';
import { useI18n } from '../../../shared/i18n/i18n';
import { dayUrl, usePlanningAddress } from '../address';
import { usePlanning } from '../api';
import { PlanningCaption, useCycleDayLabel } from '../PlanningCaption';
import { PlanningLayout } from '../PlanningLayout';
import { RoomHeading } from '../RoomHeading';
import { SlotTable } from '../SlotTable';

export function DayPlanningPage() {
  const { t, locale } = useI18n();
  const { selection, date: requestedDate, isPrinted } = usePlanningAddress();
  const planning = usePlanning('day', selection, requestedDate);
  const { date, room, area, slots, usesPeriods, isClosed } = planning;
  const urlOf = (day: string) => dayUrl('jour', day, room ? { room } : { area: area.id });
  const cycleDay = useCycleDayLabel()(planning.cycleDay);

  return (
    <PlanningLayout view="jour" date={date} room={room}>
      {(controls) => (
        <SlotTable
          className="jour"
          view="jour"
          slots={slots}
          usesPeriods={usesPeriods}
          returnRoom={room}
          isPrinted={isPrinted}
          columns={planning.rooms.map((plannedRoom) => ({
            ...plannedRoom,
            key: plannedRoom.id,
            room: plannedRoom.id,
            date,
            isClosed,
            heading: <RoomHeading room={plannedRoom} date={date} isPrinted={isPrinted} />,
            headingClass: plannedRoom.isAvailable ? undefined : 'avertissement',
          }))}
          caption={
            <PlanningCaption
              controls={controls}
              url={urlOf(date)}
              previous={{ label: 'daybefore', url: urlOf(planning.previousDay) }}
              next={{ label: 'dayafter', url: urlOf(planning.nextDay) }}
              dayType={planning.dayType}
              title={
                <>
                  {area.name} - {t('all_areas')} {cycleDay && ` - ${cycleDay}`}
                  <br />
                  {capitalize(longDate(date, locale))}
                </>
              }
            />
          }
        />
      )}
    </PlanningLayout>
  );
}
