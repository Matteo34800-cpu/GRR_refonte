import type { ReactNode } from 'react';
import { Link } from 'react-router';

import { useI18n } from '../../../shared/i18n/i18n';
import { dayUrl } from '../address';
import type { DayPlanning, DayRoom } from '../api';
import { BookingBlock, bookingClass } from '../BookingBlock';
import { PlanningIcon } from '../icons';
import { RoomHeading } from '../RoomHeading';

const HOURS_WIDTH = 8;
const ROOMS_WIDTH = 90;

export function DayTable({ planning, caption, isPrinted }: { planning: DayPlanning; caption: ReactNode; isPrinted: boolean }) {
  const { t } = useI18n();
  const { slots, rooms, date } = planning;
  return (
    <table className="jour floatthead table-striped table-bordered">
      <caption>{caption}</caption>
      <thead>
        <tr>
          <td className="cell_hours" style={{ width: `${HOURS_WIDTH}%` }}>
            {t(planning.usesPeriods ? 'period' : 'time')}
          </td>
          {rooms.map((room) => (
            <th key={room.id} style={{ width: `${ROOMS_WIDTH / rooms.length}%` }} className={room.isAvailable ? undefined : 'avertissement'}>
              <RoomHeading room={room} date={date} isPrinted={isPrinted} />
            </th>
          ))}
        </tr>
      </thead>
      <tbody>
        {slots.map(({ label }, slot) => (
          <tr key={slot}>
            <td className={slot % 2 ? 'cell_hours' : 'cell_hours2'}>{label}</td>
            {rooms.map((room) => (
              <SlotCell key={room.id} planning={planning} room={room} slot={slot} isPrinted={isPrinted} />
            ))}
          </tr>
        ))}
      </tbody>
    </table>
  );
}

function SlotCell({ planning, room, slot, isPrinted }: { planning: DayPlanning; room: DayRoom; slot: number; isPrinted: boolean }) {
  const { t } = useI18n();
  const booking = room.bookings.find(({ firstSlot, slotCount }) => slot >= firstSlot && slot < firstSlot + slotCount);
  if (booking) {
    // Une réservation occupe plusieurs lignes : sa case n'est écrite que sur la première
    return (
      slot === booking.firstSlot && (
        <td rowSpan={booking.slotCount} className={`resadrag ${bookingClass(booking)}`}>
          <BookingBlock booking={booking} date={planning.date} page="jour" />
        </td>
      )
    );
  }

  const className = room.isAvailable ? 'empty_cell' : 'avertissement';
  if (planning.isClosed) {
    return (
      <td className={className}>
        <PlanningIcon name="closed" title={t('reservation_impossible')} />
      </td>
    );
  }
  if (isPrinted || !room.bookableSlots.includes(slot)) {
    return <td className={className} />;
  }
  return (
    <td className={`dragdrop ${className}`}>
      <Link to={bookingFormUrl(planning, room, slot)} title={t('cliquez_pour_effectuer_une_reservation')}>
        <i className="fa-solid fa-plus" aria-hidden="true" />
      </Link>
    </td>
  );
}

function bookingFormUrl({ slots, date, room: roomShown }: DayPlanning, room: DayRoom, index: number): string {
  const { hour, minute, period } = slots[index]!;
  return dayUrl('editentree', date, {
    room: room.id,
    page: 'jour',
    room_back: roomShown ?? 0,
    ...(period === null ? { hour: String(hour).padStart(2, '0'), minute: String(minute).padStart(2, '0') } : { period }),
  });
}
