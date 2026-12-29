import type { ReactNode } from 'react';

import type { CalendarDate } from '../../shared/date';
import { useI18n } from '../../shared/i18n/i18n';
import type { Slot, SlotColumn } from './api';
import { BookingBlock, bookingClass } from './BookingBlock';
import { ClosedIcon, FreePlace, NewBookingLink } from './cells';
import { useMovableBooking } from './moving/moving';
import { StretchHandles } from './moving/StretchHandles';
import type { PlanningView } from './views';

export interface Column extends SlotColumn {
  key: string | number;
  heading: ReactNode;
  headingClass?: string;
  date: CalendarDate;
  room: number;
  isAvailable: boolean;
  isClosed: boolean;
}

interface Props {
  className: string;
  caption: ReactNode;
  view: PlanningView;
  slots: Slot[];
  usesPeriods: boolean;
  columns: Column[];
  /** Ressource à afficher au retour d'une réservation ; aucune pour tout le domaine. */
  returnRoom: number | null;
  isPrinted: boolean;
}

const HOURS_WIDTH = 8;
const COLUMNS_WIDTH = 90;

/** Grille horaire : une ligne par créneau, une colonne par ressource ou par jour. */
export function SlotTable({ className, caption, slots, usesPeriods, columns, ...cell }: Props) {
  const { t } = useI18n();
  return (
    <table className={`${className} floatthead table-striped table-bordered`}>
      <caption>{caption}</caption>
      <thead>
        <tr>
          <td className="cell_hours" style={{ width: `${HOURS_WIDTH}%` }}>
            {t(usesPeriods ? 'period' : 'time')}
          </td>
          {columns.map(({ key, heading, headingClass }) => (
            <th key={key} style={{ width: `${COLUMNS_WIDTH / columns.length}%` }} className={headingClass}>
              {heading}
            </th>
          ))}
        </tr>
      </thead>
      <tbody>
        {slots.map((slot, index) => (
          <tr key={index}>
            <td className={index % 2 ? 'cell_hours' : 'cell_hours2'}>{slot.label}</td>
            {columns.map((column) => (
              <SlotCell key={column.key} {...cell} slots={slots} column={column} slot={slot} index={index} />
            ))}
          </tr>
        ))}
      </tbody>
    </table>
  );
}

interface CellProps extends Pick<Props, 'view' | 'slots' | 'returnRoom' | 'isPrinted'> {
  column: Column;
  slot: Slot;
  index: number;
}

function SlotCell({ column, slots, slot, index, view, returnRoom, isPrinted }: CellProps) {
  const booking = column.bookings.find(({ firstSlot, slotCount }) => index >= firstSlot && index < firstSlot + slotCount);
  if (booking) {
    // Une réservation occupe plusieurs lignes : sa case n'est écrite que sur la première
    return (
      index === booking.firstSlot && (
        <BookedCell booking={booking} date={column.date} slots={slots} view={view} />
      )
    );
  }

  const className = column.isAvailable ? 'empty_cell' : 'avertissement';
  if (column.isClosed) {
    return (
      <td className={className}>
        <ClosedIcon />
      </td>
    );
  }
  if (isPrinted || !column.bookableSlots.includes(index)) {
    return <td className={className} />;
  }
  return (
    <FreePlace place={{ room: column.room, date: column.date, slot }} className={className}>
      <NewBookingLink room={column.room} date={column.date} view={view} returnRoom={returnRoom} slot={slot} />
    </FreePlace>
  );
}

type BookedCellProps = Pick<Props, 'view' | 'slots'> & { booking: SlotColumn['bookings'][number]; date: CalendarDate };

function BookedCell({ booking, date, slots, view }: BookedCellProps) {
  const { className, ...events } = useMovableBooking(booking.id);
  return (
    <td {...events} rowSpan={booking.slotCount} className={`resadrag ${bookingClass(booking)} ${className}`}>
      <BookingBlock booking={booking} date={date} page={view} />
      <StretchHandles booking={booking} date={date} slots={slots} />
    </td>
  );
}
