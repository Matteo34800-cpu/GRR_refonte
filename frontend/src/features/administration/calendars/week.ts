import { dayName } from '../../../shared/date';

/** L'administration montre toujours les semaines à partir du lundi. */
export const WEEK_START = 1;
export const WEEKDAYS = [1, 2, 3, 4, 5, 6, 0];

/** « lundis » */
export const everyWeekday = (day: number, locale: string) => `${dayName(day, locale, 'weekday')}s`;
