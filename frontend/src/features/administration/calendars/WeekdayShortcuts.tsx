import { capitalize, dayName, daysBetween, weekday, type CalendarDate } from '../../../shared/date';
import { useI18n } from '../../../shared/i18n/i18n';
import type { CheckedDays } from './useCheckedDays';
import { everyWeekday, WEEKDAYS } from './week';

/** Coche ou décoche d'un clic tous les lundis, tous les mardis… ou tous les jours d'une période. */
export function WeekdayShortcuts({ days, firstDay, lastDay }: { days: CheckedDays; firstDay: CalendarDate; lastDay: CalendarDate }) {
  const { t, locale } = useI18n();
  const all = daysBetween(firstDay, lastDay);
  return (
    <div className="table-responsive mb-3">
      <table className="table table-sm table-borderless mb-0 w-auto">
        <tbody>
          {WEEKDAYS.map((day) => (
            <tr key={day}>
              <td className="py-0 pr-3">{capitalize(dayName(day, locale, 'weekday'))}</td>
              {[true, false].map((isChecked) => (
                <td key={String(isChecked)} className={`py-0 ${isChecked ? '' : 'pl-3'}`}>
                  <button type="button" className="btn btn-link btn-sm p-0" onClick={() => days.setAll(all.filter((date) => weekday(date) === day), isChecked)}>
                    {t(isChecked ? 'check_all_the' : 'uncheck_all_the')}
                    {everyWeekday(day, locale)}
                  </button>
                </td>
              ))}
            </tr>
          ))}
        </tbody>
      </table>
      <button type="button" className="btn btn-outline-secondary btn-sm mt-2" onClick={() => days.setAll(all, true)}>
        {t('admin_calend_jour_cycle_tout_cocher')}
      </button>{' '}
      <button type="button" className="btn btn-outline-secondary btn-sm mt-2" onClick={days.clear}>
        {t('uncheck_all_')}
      </button>
    </div>
  );
}
