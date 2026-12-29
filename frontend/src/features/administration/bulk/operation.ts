import type { CalendarDate } from '../../../shared/date';

export interface BulkArea {
  id: number;
  name: string;
  /** Les créneaux ont un intitulé au lieu d'une heure. */
  usesPeriods: boolean;
  periods: string[];
  openingTime: string;
  types: { letter: string; name: string }[];
  rooms: { id: number; name: string }[];
}

export interface BulkChoices {
  firstDay: CalendarDate;
  lastDay: CalendarDate;
  people: { login: string; name: string }[];
  defaultBeneficiary: string;
  areas: BulkArea[];
}

/** Ce que l'on fait, sur quelles ressources et à quelles heures. Les journées sont gardées à part. */
export interface Operation {
  isDeletion: boolean;
  areas: number[];
  rooms: number[];
  beneficiary: string;
  title: string;
  description: string;
  type: string;
  startTime: string;
  endTime: string;
  firstPeriod: number;
  lastPeriod: number;
}

/** Domaines de types différents : on ne peut leur donner le même horaire que pour la journée entière. */
export type HoursKind = 'times' | 'periods' | 'day';

export function hoursKind(areas: BulkArea[]): HoursKind {
  if (areas.every(({ usesPeriods }) => usesPeriods)) {
    return 'periods';
  }
  return areas.some(({ usesPeriods }) => usesPeriods) ? 'day' : 'times';
}

/** Types de réservation acceptés dans tous ces domaines. */
export const commonTypes = ([first, ...others]: BulkArea[]) => (first?.types ?? []).filter(({ letter }) => others.every(({ types }) => types.some((type) => type.letter === letter)));
