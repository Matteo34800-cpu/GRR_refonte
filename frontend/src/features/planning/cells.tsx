import { Link } from 'react-router';

import type { CalendarDate } from '../../shared/date';
import { useI18n } from '../../shared/i18n/i18n';
import { dayUrl } from './address';
import type { ListedBooking, Slot } from './api';
import { BookingBlock, bookingClass, CompactBookingBlock } from './BookingBlock';
import { PlanningIcon } from './icons';
import type { PlanningView } from './views';

export function ClosedIcon() {
  const { t } = useI18n();
  return <PlanningIcon name="closed" title={t('reservation_impossible')} />;
}

interface NewBookingProps {
  room: number;
  date: CalendarDate;
  view: PlanningView;
  returnRoom: number | null;
  /** Absent dans les plannings sans grille horaire : le formulaire propose alors l'heure. */
  slot?: Slot;
}

export function NewBookingLink({ room, date, view, returnRoom, slot }: NewBookingProps) {
  const { t } = useI18n();
  const url = dayUrl('editentree', date, { room, page: view, room_back: returnRoom ?? 0, ...(slot && slotParams(slot)) });
  return (
    <Link to={url} title={t('cliquez_pour_effectuer_une_reservation')}>
      <i className="fa-solid fa-plus" aria-hidden="true" />
    </Link>
  );
}

function slotParams({ hour, minute, period }: Slot): Record<string, string | number> {
  return period === null ? { hour: String(hour).padStart(2, '0'), minute: String(minute).padStart(2, '0') } : { period };
}

interface DayBookingsProps {
  bookings: (ListedBooking & { room?: string })[];
  /** Au-delà, des points de suspension. */
  max?: number;
  date: CalendarDate;
  page: string;
  compact?: boolean;
}

/** Réservations d'un jour, l'une sous l'autre. */
export function DayBookings({ bookings, max = Infinity, date, page, compact = false }: DayBookingsProps) {
  const Block = compact ? CompactBookingBlock : BookingBlock;
  return (
    <>
      {bookings.slice(0, max).map(({ room, ...booking }) => (
        <table key={booking.id} className="resadrag pleine center table-bordered">
          <tbody>
            <tr>
              <td className={bookingClass(booking)}>
                <Block booking={booking} date={date} page={page} room={room} />
              </td>
            </tr>
          </tbody>
        </table>
      ))}
      {bookings.length > max && <p>...</p>}
    </>
  );
}
