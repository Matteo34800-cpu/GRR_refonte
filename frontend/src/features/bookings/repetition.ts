import type { CalendarDate } from '../../shared/date';

/** Numéros des règles de répétition, partagés avec l'API et les traductions « rep_type_… ». */
export const rules = { daily: 1, weekly: 2, monthlyByDate: 3, yearly: 4, monthlyByWeekday: 5, cycleDay: 6, monthlyByRank: 7 } as const;

/** Seules les valeurs utiles à la règle choisie comptent. */
export interface Repetition {
  rule: number;
  /** 1 pour toutes les semaines, 2 pour une semaine sur deux… */
  weeksInterval: number;
  /** 0 pour dimanche. */
  weekdays: number[];
  /** Rang dans le mois : 0 pour le premier, 5 pour le dernier. */
  rank: number;
  weekday: number;
  cycleDay: number;
  lastDay: CalendarDate;
  skipsPublicHolidays: boolean;
  skipsSchoolHolidays: boolean;
}

export function weeksIntervalLabel(weeks: number): string {
  return weeks > 1 ? `week_1_of_${weeks}` : 'every_week';
}
