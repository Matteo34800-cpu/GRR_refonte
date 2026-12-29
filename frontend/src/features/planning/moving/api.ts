import { useMutation, useQueryClient } from '@tanstack/react-query';

import { api, ApiError } from '../../../shared/api/client';
import { formatDate, type CalendarDate } from '../../../shared/date';
import { useI18n } from '../../../shared/i18n/i18n';
import { refreshBookings } from '../../bookings/api';
import type { Slot } from '../api';

/** Case où lâcher une réservation. La ressource ou le créneau manque quand le planning ne le montre pas : il est alors gardé. */
export interface Place {
  room?: number;
  date: CalendarDate;
  slot?: Slot;
}

export type Edge = 'start' | 'end';

type Change = { id: number; place: Place; edge?: Edge };

/** Déplace une réservation, ou seulement son début ou sa fin. */
export function useChangePlace() {
  const { t, locale } = useI18n();
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: ({ id, edge, place: { room, date, slot } }: Change) =>
      api.put<void>(`/bookings/${id}/${edge ? 'edge' : 'place'}`, { edge, room, date, ...(slot && slotOf(slot)) }),
    onSuccess: () => refreshBookings(queryClient),
    onError: (error, { place }) => {
      const message = t(error.message, error instanceof ApiError ? error.params : {});
      const isTaken = error instanceof ApiError && error.status === 409;
      window.alert(isTaken ? `${message} ${formatDate(place.date, locale, ['day', 'month', 'year'])}` : message);
    },
  });
}

function slotOf(slot: Slot) {
  return slot.period === null ? { time: clock(slot.hour * 60 + slot.minute) } : { period: slot.period };
}

/** @param minutes depuis minuit */
export function clock(minutes: number): string {
  return [Math.floor(minutes / 60) % 24, minutes % 60].map((part) => String(part).padStart(2, '0')).join(':');
}
