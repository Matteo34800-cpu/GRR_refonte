import { use, useState, type PointerEvent } from 'react';

import type { CalendarDate } from '../../../shared/date';
import { useI18n } from '../../../shared/i18n/i18n';
import type { Slot, SlotColumn } from '../api';
import { clock, type Edge } from './api';
import { MovingContext } from './moving';

interface Props {
  booking: SlotColumn['bookings'][number];
  date: CalendarDate;
  slots: Slot[];
}

interface Preview {
  edge: Edge;
  /** Ligne où se trouve maintenant le bord tiré. */
  slot: number;
  top: number;
  height: number;
}

const DEFAULT_SLOT_MINUTES = 30;

/** Bords haut et bas d'une réservation, à tirer pour changer son début ou sa fin. */
export function StretchHandles({ booking, date, slots }: Props) {
  const { t } = useI18n();
  const moving = use(MovingContext);
  const [preview, setPreview] = useState<Preview | null>(null);
  if (!moving) {
    return null;
  }
  const first = booking.firstSlot;
  const last = Math.min(first + booking.slotCount, slots.length) - 1;

  /** Cadre à dessiner quand le bord suit la souris. Le début ne peut pas dépasser la fin. */
  function follow(edge: Edge, { currentTarget, clientY }: PointerEvent<HTMLElement>): Preview {
    const rows = [...currentTarget.closest('tbody')!.rows].map((row) => row.getBoundingClientRect());
    const pointed = rows.findIndex(({ bottom }) => clientY <= bottom);
    const row = pointed === -1 ? rows.length - 1 : pointed;
    const slot = edge === 'start' ? Math.min(row, last) : Math.max(row, first);
    const top = rows[edge === 'start' ? slot : first]!.top;
    const bottom = rows[edge === 'start' ? last : slot]!.bottom;
    return { edge, slot, top: top - currentTarget.closest('td')!.getBoundingClientRect().top, height: bottom - top };
  }

  function release() {
    const slot = preview && slots[preview.slot];
    if (slot && preview.slot !== (preview.edge === 'start' ? first : last)) {
      moving!.stretch(booking.id, preview.edge, { date, slot });
    }
    setPreview(null);
  }

  return (
    <>
      {(['start', 'end'] as const).map((edge) => (
        <div
          key={edge}
          className={`resa-resize-handle bord-${edge}`}
          title={t(edge === 'start' ? 'etirer_reservation_debut' : 'etirer_reservation')}
          // Tirer le bord ne doit pas déplacer la réservation
          onMouseDown={(event) => event.preventDefault()}
          onPointerDown={(event) => {
            if (event.button === 0) {
              event.currentTarget.setPointerCapture(event.pointerId);
              setPreview(follow(edge, event));
            }
          }}
          onPointerMove={(event) => preview && setPreview(follow(edge, event))}
          onPointerUp={release}
          onPointerCancel={() => setPreview(null)}
        />
      ))}
      {preview && (
        <div className={`resa-resize-preview bord-${preview.edge}`} style={{ top: preview.top, height: preview.height }}>
          <span>{edgeLabel(preview, slots)}</span>
        </div>
      )}
    </>
  );
}

/** Heure du bord tiré : le début de son créneau, ou la fin pour le bord du bas. */
function edgeLabel({ edge, slot }: Preview, slots: Slot[]): string {
  const { hour, minute, period, label } = slots[slot]!;
  const start = hour * 60 + minute;
  if (edge === 'start') {
    return `${period === null ? clock(start) : label} →`;
  }
  const [one, two] = slots;
  const length = one && two ? (two.hour - one.hour) * 60 + two.minute - one.minute : DEFAULT_SLOT_MINUTES;
  return `→ ${period === null ? clock(start + length) : label}`;
}
