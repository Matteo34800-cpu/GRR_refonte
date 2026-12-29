import { longDate } from '../../shared/date';
import { useI18n } from '../../shared/i18n/i18n';
import type { Duration, Moment } from './api';

export function useBookingFormat() {
  const { t, locale } = useI18n();
  return {
    /** « mardi 29 décembre 2026 - 09:00 », ou « M1, mardi 29 décembre 2026 » avec des créneaux intitulés. */
    moment: ({ date, time }: Moment, usesPeriods = false) => (usesPeriods ? `${time}, ${longDate(date, locale)}` : `${longDate(date, locale)} - ${time}`),
    duration: (duration: Duration) => duration.map(({ unit, count }) => `${count} ${t(unit)}`).join(', '),
  };
}
