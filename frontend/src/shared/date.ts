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

/** Numéro de semaine ISO : la semaine appartient à l'année de son jeudi. */
export function isoWeek(date: CalendarDate): number {
  const thursday = new Date(new Date(date).getTime() + (4 - (weekday(date) || 7)) * DAY);
  return Math.ceil(((thursday.getTime() - Date.UTC(thursday.getUTCFullYear(), 0, 1)) / DAY + 1) / 7);
}

function part(date: Date, locale: string, options: Intl.DateTimeFormatOptions): string {
  return new Intl.DateTimeFormat(locale, options).format(date);
}

/** « mardi 29 décembre 2026 » : même ordre dans toutes les langues, comme l'ancienne version. */
export function longDate(date: CalendarDate | Date, locale: string): string {
  const value = new Date(date);
  // Une date de calendrier est à minuit UTC ; un instant se lit dans le fuseau du navigateur
  const zone = typeof date === 'string' ? { timeZone: 'UTC' } : {};
  const { day, month } = Object.fromEntries(
    new Intl.DateTimeFormat(locale, { day: '2-digit', month: 'long', ...zone }).formatToParts(value).map(({ type, value: text }) => [type, text]),
  );
  return [part(value, locale, { weekday: 'long', ...zone }), day, month, part(value, locale, { year: 'numeric', ...zone })].join(' ');
}

export function monthName(date: CalendarDate, locale: string): string {
  return part(new Date(date), locale, { month: 'long', timeZone: 'UTC' });
}

/** @param dayOfWeek 0 pour dimanche */
export function shortDayName(dayOfWeek: number, locale: string): string {
  return part(new Date(Date.UTC(2000, 0, 2 + dayOfWeek)), locale, { weekday: 'short', timeZone: 'UTC' });
}

export function capitalize(text: string): string {
  return text.charAt(0).toUpperCase() + text.slice(1);
}
