import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';

import { api } from '../../../shared/api/client';
import { refreshBookings, type Moment } from '../api';

export interface PendingBooking {
  id: number;
  /** Site ou domaine, selon showsSites. */
  place: string;
  room: string;
  usesPeriods: boolean;
  start: Moment;
  creator: string;
  beneficiary: string;
}

export interface Decision {
  bookingIds: number[];
  isAccepted: boolean;
  /** Étend la décision aux autres réservations de la série encore en attente. */
  wholeSeries?: boolean;
  reason?: string;
}

export function usePendingBookings() {
  return useQuery({ queryKey: ['moderation'], queryFn: () => api.get<{ showsSites: boolean; bookings: PendingBooking[] }>('/moderation') });
}

export function useDecision(onDone?: () => void) {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (decision: Decision) => api.post<{ moderated: number }>('/moderation', decision),
    onSuccess: () => {
      onDone?.();
      return refreshBookings(queryClient);
    },
  });
}
