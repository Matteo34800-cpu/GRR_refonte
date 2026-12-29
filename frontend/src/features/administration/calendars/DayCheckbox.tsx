import { dateParts, longDate, type CalendarDate } from '../../../shared/date';
import { useI18n } from '../../../shared/i18n/i18n';
import type { CheckedDays } from './useCheckedDays';

/** Case à cocher d'un jour, dans une cellule d'un mois. */
export function DayCheckbox({ day, days }: { day: CalendarDate; days: CheckedDays }) {
  const { locale } = useI18n();
  return (
    <td className="p-1">
      <label className="d-block mb-0 font-weight-normal small" htmlFor={`jour-${day}`}>
        {dateParts(day).day}
      </label>
      <input type="checkbox" id={`jour-${day}`} aria-label={longDate(day, locale)} checked={days.has(day)} onChange={() => days.toggle(day)} />
    </td>
  );
}
