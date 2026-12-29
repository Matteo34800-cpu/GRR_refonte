/** Dates sans heure, au format « AAAA-MM-JJ » de l'API. Les calculs se font en UTC pour ignorer les changements d'heure. */
export type CalendarDate = string;

const DAY = 86_400_000;

export function calendarDate(year: number, month: number, day: number): CalendarDate {
  return new Date(Date.UTC(year, month - 1, day)).toISOString().slice(0, 10);
}

export function today(): CalendarDate {
  const now = new Date();
  return calendarDate(now.getFullYear(), now.getMonth() + 1, now.getDate());
}

export function dateParts(date: CalendarDate): { year: number; month: number; day: number } {
  const [year = 0, month = 0, day = 0] = date.split('-').map(Number);
  return { year, month, day };
}

/** 0 pour dimanche. */
export function weekday(date: CalendarDate): number {
  return new Date(date).getUTCDay();
}

export function daysInMonth(year: number, month: number): number {
  return dateParts(calendarDate(year, month + 1, 0)).day;
}

/** Premier jour du mois, avancé ou reculé. */
export function addMonths(date: CalendarDate, months: number): CalendarDate {
  const { year, month } = dateParts(date);
  return calendarDate(year, month + months, 1);
}

/** Mois touchés par une période, chacun par son premier jour. */
export function monthsBetween(first: CalendarDate, last: CalendarDate): CalendarDate[] {
  const months: CalendarDate[] = [];
  for (let month = addMonths(first, 0); month <= last; month = addMonths(month, 1)) {
    months.push(month);
  }
  return months;
}

/** Tous les jours d'une période, bornes comprises. */
export function daysBetween(first: CalendarDate, last: CalendarDate): CalendarDate[] {
  const count = Math.round((new Date(last).getTime() - new Date(first).getTime()) / DAY) + 1;
  const { year, month, day } = dateParts(first);
  return Array.from({ length: Math.max(count, 0) }, (_, index) => calendarDate(year, month, day + index));
}

/** Semaines d'un mois. Les cases qui tombent dans un autre mois sont nulles. */
export function weeksOfMonth(month: CalendarDate, weekStart: number): (CalendarDate | null)[][] {
  const { year, month: number } = dateParts(month);
  const lastDay = daysInMonth(year, number);
  const weeks = [];
  for (let first = 1 - ((weekday(month) + 7 - weekStart) % 7); first <= lastDay; first += 7) {
    weeks.push(Array.from({ length: 7 }, (_, index) => (first + index >= 1 && first + index <= lastDay ? calendarDate(year, number, first + index) : null)));
  }
  return weeks;
}

/** Numéro de semaine ISO : la semaine appartient à l'année de son jeudi. */
export function isoWeek(date: CalendarDate): number {
  const thursday = new Date(new Date(date).getTime() + (4 - (weekday(date) || 7)) * DAY);
  return Math.ceil(((thursday.getTime() - Date.UTC(thursday.getUTCFullYear(), 0, 1)) / DAY + 1) / 7);
}

const dateWords = {
  weekday: { weekday: 'long' },
  shortWeekday: { weekday: 'short' },
  day: { day: '2-digit', month: 'long' },
  month: { month: 'long' },
  shortMonth: { month: 'short' },
  year: { year: 'numeric' },
} satisfies Record<string, Intl.DateTimeFormatOptions>;

/**
 * Écrit une date avec les mots demandés, toujours dans cet ordre : « mardi 29 décembre 2026 », « mar. 29 ».
 * Une date de calendrier est à minuit UTC ; un instant se lit dans le fuseau du navigateur.
 */
export function formatDate(date: CalendarDate | Date, locale: string, words: (keyof typeof dateWords)[]): string {
  const value = new Date(date);
  const zone = typeof date === 'string' ? { timeZone: 'UTC' } : {};
  return words
    .map((word) => {
      const parts = new Intl.DateTimeFormat(locale, { ...dateWords[word], ...zone }).formatToParts(value);
      const type = word === 'day' ? 'day' : word.toLowerCase().replace('short', '');
      return parts.find((part) => part.type === type)?.value ?? '';
    })
    .join(' ');
}

export function longDate(date: CalendarDate | Date, locale: string): string {
  return formatDate(date, locale, ['weekday', 'day', 'month', 'year']);
}

/** @param dayOfWeek 0 pour dimanche */
export function dayName(dayOfWeek: number, locale: string, width: 'weekday' | 'shortWeekday'): string {
  return formatDate(calendarDate(2000, 1, 2 + dayOfWeek), locale, [width]);
}

export function capitalize(text: string): string {
  return text.charAt(0).toUpperCase() + text.slice(1);
}

/** « 2026-12-29 » devient « 29/12/2026 ». */
export function shortDate(date: CalendarDate): string {
  return date.split('-').reverse().join('/');
}

/** « 2026-12-29 14:05 » devient « 29/12/2026 14:05 ». */
export function formatDateTime(dateTime: string): string {
  const [date = '', time = ''] = dateTime.split(' ');
  return `${shortDate(date)} ${time}`;
}

/** « 2027-01-05 08:00:00 » s'affiche « 05-01-2027 08:00:00 ». */
export function displayMoment(moment: string): string {
  return moment.replace(/^(\d+)-(\d+)-(\d+)/, '$3-$2-$1');
}
