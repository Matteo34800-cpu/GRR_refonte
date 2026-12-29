import { useQuery } from '@tanstack/react-query';

import { api } from '../../shared/api/client';
import type { CalendarDate } from '../../shared/date';
import type { Duration, Moment } from '../bookings/api';
import type { Option } from '../planning/api';

export interface ReportForm {
  start: CalendarDate;
  end: CalendarDate;
  hasSites: boolean;
  /** Le nom précise le domaine. */
  customFields: Option[];
}

/** « site », « area », « room », « type », « title », « description », « beneficiary », ou « custom » et le numéro d'un champ additionnel. */
export type FieldName = string;

export interface Condition {
  field: FieldName;
  contains: boolean;
  text: string;
}

export interface ReportCriteria {
  start: CalendarDate;
  end: CalendarDate;
  matchesAll: boolean;
  conditions: Condition[];
  listsEntries: boolean;
  groupBy: FieldName | null;
}

export interface ReportEntry {
  id: number;
  site: string;
  area: string;
  room: string;
  roomDescription: string;
  usesPeriods: boolean;
  start: Moment;
  end: Moment;
  duration: Duration;
  type: string;
  updated: Moment;
  startsAt: number;
  endsAt: number;
  updatedAt: number;
  moderation: 'pending' | 'accepted' | 'refused' | null;
  /** Dans l'ordre des champs du formulaire. */
  customFields: string[];
  /** Null dans une ressource confidentielle. */
  details: { title: string; description: string; beneficiary: string } | null;
}

/** Nombre de réservations, et heures ou créneaux réservés. */
export interface Tally {
  count: number;
  amount: number;
}

export interface ReportSummary {
  countsPeriods: boolean;
  columns: { area: string; room: string }[];
  lines: { label: string; cells: (Tally | null)[]; total: Tally }[];
  totals: Tally[];
  grandTotal: Tally;
}

export interface Report {
  count: number;
  entries: ReportEntry[];
  summaries: ReportSummary[];
}

export function useReportForm() {
  return useQuery({ queryKey: ['report', 'form'], queryFn: () => api.get<ReportForm>('/report/form') });
}

export function useReport(criteria: ReportCriteria | null) {
  return useQuery({ queryKey: ['report', criteria], queryFn: () => api.post<Report>('/report', criteria), enabled: criteria !== null });
}
