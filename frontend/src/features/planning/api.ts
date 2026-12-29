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
  /** Déplacer et étirer les réservations à la souris. */
  canMoveBookings: boolean;
  /** Lâcher une réservation sur une autre pour les échanger. */
  canSwapBookings: boolean;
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

/** Heures d'une réservation dans un jour. Sans début ni fin, elle occupe toute la journée. */
export interface Hours {
  start: string | null;
  end: string | null;
  continuesBefore?: boolean;
  continuesAfter?: boolean;
}

/** Ce que cette personne peut lire d'une réservation, dans la case ou dans l'infobulle. */
export interface BookingContent {
  hours: Hours | null;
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

export interface PlannedDay {
  date: CalendarDate;
  dayType: 'publicHoliday' | 'schoolHoliday' | null;
  /** Numéro, ou nom choisi par l'administrateur. */
  cycleDay: string | null;
  isClosed: boolean;
}

/** Une colonne d'une grille horaire. */
export interface SlotColumn {
  bookings: (PlannedBooking & { firstSlot: number; slotCount: number })[];
  bookableSlots: number[];
}

export type DayRoom = PlannedRoom & SlotColumn;

export interface DayPlanning extends PlannedDay {
  previousDay: CalendarDate;
  nextDay: CalendarDate;
  area: Option;
  room: number | null;
  usesPeriods: boolean;
  slots: Slot[];
  rooms: DayRoom[];
}

interface PeriodPlanning {
  date: CalendarDate;
  firstDay: CalendarDate;
  lastDay: CalendarDate;
  previous: CalendarDate;
  next: CalendarDate;
}

export interface RoomWeekPlanning extends PeriodPlanning {
  area: Option;
  room: PlannedRoom;
  usesPeriods: boolean;
  slots: Slot[];
  days: (PlannedDay & SlotColumn)[];
}

export type ListedBooking = PlannedBooking & { start: number };

/** Réservations de chaque ressource jour par jour. Les jours des ressources sont dans l'ordre de « days ». */
export interface BookingList {
  area: Option;
  usesPeriods: boolean;
  maxBookingsPerDay: number;
  days: PlannedDay[];
  rooms: (PlannedRoom & { days: { bookings: ListedBooking[]; isBookable: boolean }[] })[];
}

export type BookingListPlanning = BookingList & PeriodPlanning & { room: number | null };

export interface MonthsPlanning {
  /** « AAAA-MM » */
  from: string;
  to: string;
  /** Première et dernière année ouvertes aux réservations. */
  years: [number, number];
  site: string | null;
  areas: BookingList[];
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

type DatedView = { day: DayPlanning; 'room-week': RoomWeekPlanning; week: BookingListPlanning; month: BookingListPlanning };

/**
 * @param date jour demandé ; sans lui, l'API choisit aujourd'hui
 * @param isWholeArea toutes les ressources du domaine, même si l'adresse en nomme une
 */
export function usePlanning<View extends keyof DatedView>(view: View, selection: URLSearchParams, date: CalendarDate | null, isWholeArea = false): DatedView[View] {
  const query = new URLSearchParams(selection);
  if (isWholeArea) {
    query.set('scope', 'area');
  }
  if (date) {
    query.set('date', date);
  }
  return usePlanningQuery(withQuery(view, query));
}

export function useMonthsPlanning(selection: URLSearchParams, months: { from: string | null; to: string | null }, isWholeSite: boolean): MonthsPlanning {
  const query = new URLSearchParams(selection);
  for (const [name, value] of Object.entries({ ...months, scope: isWholeSite ? 'site' : null })) {
    if (value) {
      query.set(name, value);
    }
  }
  return usePlanningQuery(withQuery('months', query));
}

export function useHomeView(): HomeView {
  return usePlanningQuery('home');
}

function withQuery(path: string, query: URLSearchParams): string {
  return query.size > 0 ? `${path}?${query}` : path;
}
