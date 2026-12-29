import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';

import { api } from '../../../shared/api/client';
import type { Navigation } from '../../planning/api';
import { refreshBookings, type Moment } from '../api';

/** Ressource et heures d'une réservation. */
export interface Place {
  room: string;
  start: Moment;
  end: Moment;
}

export interface ExchangeableBooking extends Place {
  id: number;
  title: string;
  description: string;
  beneficiary: string;
  type: string;
  color: string;
  usesPeriods: boolean;
}

export type MovedBooking = ExchangeableBooking & { after: Place };

type Colors = Pick<Navigation, 'colors'>;

export function useExchangeChoices(id: number) {
  return useQuery({
    queryKey: ['bookings', id, 'exchanges'],
    queryFn: () => api.get<{ booking: ExchangeableBooking; others: ExchangeableBooking[] } & Colors>(`/bookings/${id}/exchanges`),
  });
}

export function useExchangePreview(id: number, otherId: number) {
  return useQuery({
    queryKey: ['bookings', id, 'exchanges', otherId],
    queryFn: () => api.get<{ booking: MovedBooking; other: MovedBooking } & Colors>(`/bookings/${id}/exchanges/${otherId}`),
  });
}

export function useExchange(id: number, otherId: number, onDone: () => void) {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: () => api.post<void>(`/bookings/${id}/exchanges/${otherId}`),
    onSuccess: () => {
      onDone();
      return refreshBookings(queryClient);
    },
  });
}
