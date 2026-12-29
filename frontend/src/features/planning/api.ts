import { useSuspenseQuery } from '@tanstack/react-query';

import { api } from '../../shared/api/client';
import type { CalendarDate } from '../../shared/date';

export interface Option {
  id: number;
  name: string;
}

export type LegendIcon =
  | 'borrowed'
  | 'toConfirm'
  | 'moderation'
  | 'key'
  | 'mailReceived'
  | 'mailExpected'
  | 'participant'
  | 'attachment'
  | 'closed';

export interface Navigation {
  listFormat: 'item' | 'select' | 'list';
  menuPosition: 'left' | 'top';
  menuStartsHidden: boolean;
  showsDateField: boolean;
  calendarCount: number;
  printOpensNewWindow: boolean;
  /** 0 pour dimanche. */
  weekStart: number;
  displayedDays: number[];
  site: number | null;
  sites: Option[];
  area: number;
  areas: Option[];
  rooms: (Option & { description: string })[];
  colors: Record<string, { background: string; text: string; icon: string }>;
  typeLegend: { name: string; color: string }[] | null;
  iconLegend: LegendIcon[] | null;
}

/** Ce que cette personne peut lire d'une réservation, dans la case ou dans l'infobulle. */
export interface BookingContent {
  hours: { start: string; end: string } | null;
  beneficiary: string | null;
  creator: string | null;
  type: string | null;
  title: string | null;
  showsNumber: boolean;
  description: string | null;
  participants: { count: number; max: number } | null;
  customFields: { name: string; value: string }[];
}

export interface PlannedBooking {
  id: number;
  color: string;
  isFull: boolean;
  cell: BookingContent;
  tooltip: BookingContent | null;
  canOpen: boolean;
  isBorrowed: boolean;
  /** Instant en secondes. */
  confirmBefore: number | null;
  awaitsModeration: boolean;
  isKeyGiven: boolean;
  /** null quand le suivi du courrier n'est pas utilisé. */
  isMailReceived: boolean | null;
  isParticipant: boolean;
  hasAttachment: boolean;
}

export interface Slot {
  label: string;
  hour: number;
  minute: number;
  period: number | null;
}

export interface PlannedRoom extends Option {
  description: string;
  capacity: number;
  isAvailable: boolean;
  isModerated: boolean;
  commentHtml: string;
  canOpenSheet: boolean;
  canConfigure: boolean;
  borrowedBooking: number | null;
}

export interface DayRoom extends PlannedRoom {
  bookings: (PlannedBooking & { firstSlot: number; slotCount: number })[];
  bookableSlots: number[];
}

export interface DayPlanning {
  date: CalendarDate;
  previousDay: CalendarDate;
  nextDay: CalendarDate;
  dayType: 'publicHoliday' | 'schoolHoliday' | null;
  cycleDay: number | string | null;
  isClosed: boolean;
  area: Option;
  room: number | null;
  usesPeriods: boolean;
  slots: Slot[];
  rooms: DayRoom[];
}

export interface HomeView {
  view: string;
  area: number | null;
  room: number | null;
  site: number | null;
}

function usePlanningQuery<T>(path: string): T {
  return useSuspenseQuery({ queryKey: ['planning', path], queryFn: () => api.get<T>(`/planning/${path}`) }).data;
}

/** @param selection ressource, domaine ou site demandé, tel qu'il est dans l'adresse */
export function useNavigation(selection: URLSearchParams): Navigation {
  return usePlanningQuery(withQuery('navigation', selection));
}

export function useDayPlanning(selection: URLSearchParams, date: CalendarDate | null): DayPlanning {
  const query = new URLSearchParams(selection);
  if (date) {
    query.set('date', date);
  }
  return usePlanningQuery(withQuery('day', query));
}

export function useHomeView(): HomeView {
  return usePlanningQuery('home');
}

function withQuery(path: string, query: URLSearchParams): string {
  return query.size > 0 ? `${path}?${query}` : path;
}
