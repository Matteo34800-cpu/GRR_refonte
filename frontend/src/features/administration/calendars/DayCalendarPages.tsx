import { useSuspenseQuery } from '@tanstack/react-query';
import { useState, type FormEvent, type ReactNode } from 'react';
import { Link } from 'react-router';

import { api } from '../../../shared/api/client';
import { daysBetween, weekday, type CalendarDate } from '../../../shared/date';
import { useI18n } from '../../../shared/i18n/i18n';
import { Html } from '../../../shared/ui/Html';
import { FloatingButtons } from '../form/FloatingButtons';
import { useSave } from '../form/useSave';
import { usePageParams } from '../usePageParams';
import { useCheckedDays, type CheckedDays } from './useCheckedDays';
import { everyWeekday, WEEKDAYS } from './week';
import { YearCalendar } from './YearCalendar';

type CalendarName = 'closed' | 'public-holidays' | 'school-holidays';

interface Calendar {
  year: number;
  years: number[];
  firstDay: CalendarDate;
  lastDay: CalendarDate;
  days: CalendarDate[];
  frenchHolidays: CalendarDate[];
  /** Null si les plannings ne montrent pas les jours fériés. */
  publicHolidays: CalendarDate[] | null;
  schoolHolidays: CalendarDate[] | null;
}

function useCalendar(name: CalendarName): Calendar {
  const { p_From_year: year } = usePageParams('p_From_year');
  return useSuspenseQuery({
    queryKey: ['admin', 'calendars', name, year],
    queryFn: () => api.get<Calendar>(`/admin/calendars/${name}${year ? `?year=${year}` : ''}`),
  }).data;
}

/** Journées pendant lesquelles personne ne peut réserver. */
export function ClosedDaysPage() {
  const { t, locale } = useI18n();
  const calendar = useCalendar('closed');
  const { publicHolidays, schoolHolidays } = calendar;
  const all = daysBetween(calendar.firstDay, calendar.lastDay);
  return (
    <CalendarForm key={calendar.year} name="closed" page="admin_calend_ignore" calendar={calendar}>
      {(days, yearChoice) => (
        <>
          <Html as="p" className="text-muted mb-3" html={t('les_journees_cochees_sont_ignorees')} />
          <div className="alert alert-warning">
            <h4>
              <i className="icon fa fa-warning" /> {t('attention')}
            </h4>
            {t('les_journees_cochees_sont_ignorees_warning')}
          </div>
          {WEEKDAYS.map((day) => (
            <Shortcut key={day} name={everyWeekday(day, locale)} days={days} concerned={all.filter((date) => weekday(date) === day)} />
          ))}
          {publicHolidays && <Shortcut name={t('holidays')} days={days} concerned={publicHolidays} />}
          {schoolHolidays && <Shortcut name={t('school_holidays')} days={days} concerned={schoolHolidays} />}
          <div className="btn-group btn-group-xs mb-1">
            <button type="button" className="btn btn-warning btn-sm" onClick={days.clear}>
              {t('uncheck_all_')}
            </button>
          </div>
          <div className="form-inline">
            {t('annee')}&nbsp;{yearChoice}
          </div>
        </>
      )}
    </CalendarForm>
  );
}

export function PublicHolidaysPage() {
  const { t } = useI18n();
  const calendar = useCalendar('public-holidays');
  if (!calendar.publicHolidays) {
    return (
      <>
        <p>{t('admin_calend_feries_inactif')}</p>
        <p>
          <Link to="?p=admin_page_reservation#p_show_feries">{t('admin_calend_feries_activer')}</Link>
        </p>
      </>
    );
  }
  return (
    <CalendarForm key={calendar.year} name="public-holidays" page="admin_calend_feries" calendar={calendar}>
      {(days, yearChoice) => (
        <>
          <p className="text-muted mb-3">{t('vacances_feries_description2')}</p>
          <div className="form-inline mb-3">
            {yearChoice}&nbsp;
            <button type="button" className="btn btn-sm btn-info" onClick={() => days.setAll(calendar.frenchHolidays.filter((day) => day >= calendar.firstDay && day <= calendar.lastDay), true)}>
              {t('vacances_feries_FR')}
            </button>
            &nbsp;
            <ClearButton days={days} />
          </div>
        </>
      )}
    </CalendarForm>
  );
}

export function SchoolHolidaysPage() {
  const { t } = useI18n();
  const calendar = useCalendar('school-holidays');
  return (
    <CalendarForm key={calendar.year} name="school-holidays" page="admin_calend_vacances" calendar={calendar}>
      {(days, yearChoice) => (
        <>
          <p className="text-muted mb-3">{t('vacances_feries_description')}</p>
          <div className="form-inline mb-3">
            {yearChoice}&nbsp;
            <ClearButton days={days} />
          </div>
        </>
      )}
    </CalendarForm>
  );
}

function CalendarForm({ name, page, calendar, children }: { name: CalendarName; page: string; calendar: Calendar; children: (days: CheckedDays, yearChoice: ReactNode) => ReactNode }) {
  const days = useCheckedDays(calendar.days);
  const save = useSave(() => api.put(`/admin/calendars/${name}`, { year: calendar.year, days: days.list() }));
  return (
    <form
      className="card"
      onSubmit={(event: FormEvent) => {
        event.preventDefault();
        save.mutate();
      }}
    >
      <div className="card-header">{children(days, <YearChoice page={page} calendar={calendar} />)}</div>
      <div className="card-body p-0">
        <YearCalendar firstDay={calendar.firstDay} lastDay={calendar.lastDay} days={days} />
      </div>
      <FloatingButtons isSaving={save.isPending} />
    </form>
  );
}

function YearChoice({ page, calendar }: { page: string; calendar: Calendar }) {
  const { t } = useI18n();
  const [year, setYear] = useState(calendar.year);
  return (
    <>
      <select className="btn btn-default btn-sm" aria-label={t('annee')} value={year} onChange={(event) => setYear(Number(event.target.value))}>
        {calendar.years.map((choice) => (
          <option key={choice}>{choice}</option>
        ))}
      </select>
      &nbsp;
      <Link to={`?p=${page}&p_From_year=${year}`} className="btn btn-sm btn-primary">
        {t('OK')}
      </Link>
    </>
  );
}

function ClearButton({ days }: { days: CheckedDays }) {
  const { t } = useI18n();
  return (
    <button type="button" className="btn btn-sm btn-info" onClick={days.clear}>
      {t('uncheck_all_')}
    </button>
  );
}

/** Deux boutons qui cochent ou décochent les mêmes jours. */
function Shortcut({ name, days, concerned }: { name: string; days: CheckedDays; concerned: CalendarDate[] }) {
  const { t } = useI18n();
  return (
    <div className="btn-group btn-group-xs mb-1 mr-1" role="group" aria-label={name.trim()}>
      <button type="button" className="btn btn-info btn-sm" onClick={() => days.setAll(concerned, true)}>
        {t('check_all_the')} {name}
      </button>
      <button type="button" className="btn btn-default btn-sm" onClick={() => days.setAll(concerned, false)}>
        {t('uncheck_all_the')} {name}
      </button>
    </div>
  );
}
