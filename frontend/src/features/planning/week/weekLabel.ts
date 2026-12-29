import { formatDate, type CalendarDate } from '../../../shared/date';
import { useI18n } from '../../../shared/i18n/i18n';

/** « mardi 29 déc. » */
export function shortDate(date: CalendarDate, locale: string): string {
  return formatDate(date, locale, ['weekday', 'day', 'shortMonth']);
}

export function useWeekLabel(): (first: CalendarDate, last: CalendarDate) => string {
  const { t, locale } = useI18n();
  return (first, last) => `${t('week')}${t('deux_points')}${shortDate(first, locale)} - ${shortDate(last, locale)}`;
}
