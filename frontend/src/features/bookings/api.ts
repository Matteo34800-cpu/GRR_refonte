import { useMutation, useQuery, useQueryClient, type QueryClient } from '@tanstack/react-query';

import { api } from '../../shared/api/client';
import type { CalendarDate } from '../../shared/date';
import type { Option } from '../planning/api';

/** L'heure est déjà écrite dans le format du domaine ; c'est le nom du créneau s'il en utilise. */
export interface Moment {
  date: CalendarDate;
  time: string;
}

export type Duration = { unit: 'weeks' | 'days' | 'hours' | 'minutes' | 'periods'; count: number }[];

export interface Person {
  name: string;
  isUnknown: boolean;
  contactUrl: string | null;
}

export interface Series {
  rule: number | null;
  weeksInterval: number;
  weekdays: number[];
  cycleDay: number | null;
  start: Moment;
  duration: Duration;
  lastDay: CalendarDate;
  skipsPublicHolidays: boolean;
  skipsSchoolHolidays: boolean;
}

export interface Lending {
  /** Null tant qu'une autre réservation retient la ressource. */
  state: 'returned' | 'borrowed' | 'borrowedWithReminder' | null;
  current: { bookingId: number; borrower: Person } | null;
  canRemind: boolean;
  tracksKey: boolean;
  tracksMail: boolean;
}

export interface BookingDetails {
  id: number;
  /** Sans titre, on montre le numéro de la réservation. */
  title: string | null;
  description: string;
  area: Option;
  room: Option;
  usesPeriods: boolean;
  start: Moment;
  end: Moment;
  duration: Duration;
  type: string;
  /** Seulement s'il n'est pas le créateur. */
  beneficiary: Person | null;
  creator: Person;
  isBorrowed: boolean;
  updated: Moment;
  customFields: { name: string; value: string }[];
  isKeyGiven: boolean;
  isMailReceived: boolean;
  confirmBefore: CalendarDate | null;
  moderation: { state: 'pending' | 'accepted' | 'refused'; moderator: string | null; reason: string | null } | null;
  series: Series | null;
  /** Null si la réservation n'accepte pas de participants. */
  participants: { max: number; people: Person[]; includesViewer: boolean } | null;
  attachments: Option[];
  /** Suivi du prêt, pour le gestionnaire. */
  lending: Lending | null;
  can: { change: boolean; copy: boolean; swap: boolean; delete: boolean; participate: boolean; registerOthers: boolean; attach: boolean; deleteAttachments: boolean; moderate: boolean; writeConfirmation: boolean; seeHistory: boolean };
}

export interface HistoryEntry {
  /** « AAAA-MM-JJ HH:MM:SS » */
  at: string;
  action: 'created' | 'changed' | 'moderated' | 'participation' | 'deleted' | 'moved' | 'borrowing' | 'mailSent' | 'exchanged' | null;
  login: string;
  detailsHtml: string;
  recipient: 'administrator' | 'beneficiary' | 'manager' | null;
  failed: boolean;
  /** Dans le journal des mails, pour un mail. */
  mailId: number | null;
}

export type DeletionScope = 'single' | 'following' | 'series';

export function useBooking(id: number) {
  return useQuery({ queryKey: ['bookings', id], queryFn: () => api.get<BookingDetails>(`/bookings/${id}`) });
}

export function useBookingHistory(id: number) {
  return useQuery({ queryKey: ['bookings', id, 'history'], queryFn: () => api.get<{ entries: HistoryEntry[] }>(`/bookings/${id}/history`) });
}

/** À appeler après tout changement : plannings, fiches et nombre de réservations à modérer. */
export async function refreshBookings(queryClient: QueryClient): Promise<void> {
  await Promise.all(['planning', 'bookings', 'moderation', 'me'].map((key) => queryClient.invalidateQueries({ queryKey: [key] })));
}

export function useDeleteBooking(id: number, onDeleted: () => void) {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (scope: DeletionScope) => api.delete<{ deleted: number }>(`/bookings/${id}?scope=${scope}`),
    onSuccess: () => {
      onDeleted();
      queryClient.removeQueries({ queryKey: ['bookings', id] });
      return refreshBookings(queryClient);
    },
  });
}
