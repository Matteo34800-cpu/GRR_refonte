import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';

import { api } from '../../shared/api/client';
import type { CalendarDate } from '../../shared/date';
import { refreshBookings, type Moment } from '../bookings/api';
import type { Option } from '../planning/api';

export interface RequestFormData {
  introductionHtml: string;
  needsCaptcha: boolean;
  today: CalendarDate;
  firstDay: CalendarDate;
  lastDay: CalendarDate;
  requester: { lastName: string; firstName: string; email: string } | null;
  areas: RequestableArea[];
}

export type RequestableArea = Option & { slotMinutes: number; rooms: Option[] };

export interface BookingRequestInput {
  lastName: string;
  firstName: string;
  email: string;
  phone: string;
  subject: string;
  roomId: number;
  date: CalendarDate;
  hour: number;
  minute: number;
  durationMinutes: number;
  captcha: string;
  locale: string;
}

export interface PendingRequest {
  id: number;
  requester: { name: string; email: string; phone: string };
  subject: string;
  area: string;
  room: string;
  start: Moment;
  end: Moment;
  received: Moment;
  isPlaceTaken: boolean;
}

export function useRequestForm() {
  return useQuery({ queryKey: ['booking-request-form'], queryFn: () => api.get<RequestFormData>('/booking-request-form') });
}

export function useSendRequest(onSettled: () => void) {
  return useMutation({ mutationFn: (input: BookingRequestInput) => api.post<void>('/booking-request-form', input), onSettled });
}

export function usePendingRequests() {
  return useQuery({ queryKey: ['moderation', 'requests'], queryFn: () => api.get<{ requests: PendingRequest[] }>('/booking-requests') });
}

export interface RequestDecision {
  id: number;
  isAccepted: boolean;
  reason?: string;
}

export function useRequestDecision() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: ({ id, ...decision }: RequestDecision) => api.post<void>(`/booking-requests/${id}`, decision),
    // Même après un refus du serveur : la demande a pu être traitée par quelqu'un d'autre
    onSettled: () => refreshBookings(queryClient),
  });
}
