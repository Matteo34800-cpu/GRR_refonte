import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';

import { api } from '../../../shared/api/client';
import { refreshBookings } from '../api';

export interface Choice {
  login: string;
  name: string;
}

/** Inscrit ou désinscrit la personne connectée. */
export function useParticipation(bookingId: number) {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (participates: boolean) => {
      const path = `/bookings/${bookingId}/participation`;
      return participates ? api.put<void>(path, {}) : api.delete<void>(path);
    },
    onSettled: () => refreshBookings(queryClient),
  });
}

export function useParticipantChoices(bookingId: number) {
  return useQuery({
    queryKey: ['bookings', bookingId, 'participants'],
    queryFn: () => api.get<{ people: Choice[]; registered: string[] }>(`/bookings/${bookingId}/participants`),
  });
}

export function useRegisterParticipants(bookingId: number) {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (logins: string[]) => api.put<void>(`/bookings/${bookingId}/participants`, { logins }),
    onSuccess: () => refreshBookings(queryClient),
  });
}
