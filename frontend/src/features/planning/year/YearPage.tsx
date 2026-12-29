import type { FormEvent } from 'react';
import { Link, useNavigate, useSearchParams } from 'react-router';

import { addMonths, calendarDate, capitalize, dateParts, formatDate, type CalendarDate } from '../../../shared/date';
import { useI18n } from '../../../shared/i18n/i18n';
import { dayUrl, usePlanningAddress } from '../address';
import { useMonthsPlanning, useNavigation, type BookingList, type MonthsPlanning, type Navigation } from '../api';
import { IconLegend, TypeLegend } from '../menu/Legends';
import { MonthGrid } from '../month/MonthGrid';
import { BackToTop } from '../PlanningLayout';
import { PlanningColors } from '../PlanningColors';
import { PrintButton } from '../PrintButton';
import '../planning.css';

/** Plusieurs mois à la suite, pour un domaine ou pour tous ceux d'un site. */
export function YearPage({ view }: { view: 'annee' | 'annee_all' }) {
  const { t, locale } = useI18n();
  const [query] = useSearchParams();
  const { selection, isPrinted } = usePlanningAddress();
  const isWholeSite = view === 'annee_all';
  const planning = useMonthsPlanning(selection, { from: monthParam(query, 'from'), to: monthParam(query, 'to') }, isWholeSite);
  const navigation = useNavigation(selection);
  const { areas, site } = planning;
  const url = yearUrl(view, selection, planning.from, planning.to);
  const title = isWholeSite ? `${site ? `${site} - ` : ''}${t('all_areas')}` : `${areas[0]?.area.name} - ${t('all_areas')}`;

  return (
    <>
      <PlanningColors colors={navigation.colors} />
      {!isPrinted && (
        <div className="row">
          <div className="col-lg-3 col-md-4 col-xs-12">{!isWholeSite && <AreaSelect navigation={navigation} planning={planning} />}</div>
          <div className="col-lg-4 col-md-6 col-xs-12">
            <MonthsForm key={url} view={view} selection={selection} planning={planning} />
          </div>
        </div>
      )}
      <div className="col-xs-12 center">
        <h4>{title}</h4>
        {!isPrinted && <PrintButton url={url} newWindow={navigation.printOpensNewWindow} />}
      </div>
      {monthsBetween(planning.from, planning.to).map((month) => (
        <div key={month}>
          {isWholeSite && (
            <h3 className="center">
              {capitalize(formatDate(month, locale, ['month', 'year']))}
            </h3>
          )}
          {areas.map((list) => (
            <MonthGrid
              key={list.area.id}
              list={list}
              month={month}
              page={view}
              canBook={false}
              caption={<GridTitle list={list} month={month} isWholeSite={isWholeSite} />}
            />
          ))}
        </div>
      ))}
      {!isPrinted && <Legends navigation={navigation} />}
      {!isPrinted && <BackToTop />}
    </>
  );
}

function GridTitle({ list, month, isWholeSite }: { list: BookingList; month: CalendarDate; isWholeSite: boolean }) {
  const { locale } = useI18n();
  return (
    <h4>
      <Link to={dayUrl('mois2_all', month, { area: list.area.id })}>
        {isWholeSite ? list.area.name : capitalize(formatDate(month, locale, ['month']))}
      </Link>{' '}
      {!isWholeSite && formatDate(month, locale, ['year'])}
    </h4>
  );
}

/** Choix du site puis du domaine, ou de tous les domaines. */
function AreaSelect({ navigation, planning }: { navigation: Navigation; planning: MonthsPlanning }) {
  const { t } = useI18n();
  const navigate = useNavigate();
  const { site, sites, area, areas } = navigation;
  const urlOf = (view: string, params: Record<string, string>) => yearUrl(view, new URLSearchParams(params), planning.from, planning.to);
  return (
    <>
      {sites.length > 1 && (
        <label className="planning-area-field">
          {t('sites')}
          {t('deux_points')}
          <select className="form-control" value={site ?? ''} onChange={(event) => void navigate(urlOf('annee', { id_site: event.target.value }))}>
            {sites.map(({ id, name }) => (
              <option key={id} value={id}>
                {name}
              </option>
            ))}
          </select>
        </label>
      )}
      <label className="planning-area-field">
        <i>{t('areas')}</i>
        <select className="form-control" value={area} onChange={(event) => void navigate(event.target.value ? urlOf('annee', { area: event.target.value }) : urlOf('annee_all', site ? { id_site: String(site) } : {}))}>
          <option value="">{t('any_area')}</option>
          {areas.map(({ id, name }) => (
            <option key={id} value={id}>
              {name}
            </option>
          ))}
        </select>
      </label>
    </>
  );
}

function MonthsForm({ view, selection, planning }: { view: string; selection: URLSearchParams; planning: MonthsPlanning }) {
  const { t } = useI18n();
  const navigate = useNavigate();

  function open(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = new FormData(event.currentTarget);
    const month = (name: string) => `${String(form.get(`${name}_year`))}-${String(form.get(`${name}_month`))}`;
    void navigate(yearUrl(view, selection, month('from'), month('to')));
  }

  return (
    <form onSubmit={open}>
      <table>
        <tbody>
          <tr>
            <td>
              {t('report_start')}
              {t('deux_points')}
            </td>
            <td>
              <MonthFields name="from" value={planning.from} label={t('report_start')} years={planning.years} />
            </td>
          </tr>
          <tr>
            <td>
              {t('report_end')}
              {t('deux_points')}
            </td>
            <td>
              <MonthFields name="to" value={planning.to} label={t('report_end')} years={planning.years} />
            </td>
          </tr>
          <tr>
            <td className="CR">
              <input type="submit" value={t('goto')} />
            </td>
          </tr>
        </tbody>
      </table>
    </form>
  );
}

function MonthFields({ name, value, label, years: [first, last] }: { name: string; value: string; label: string; years: [number, number] }) {
  const { t, locale } = useI18n();
  const [year, month] = value.split('-');
  return (
    <>
      <select className="btn btn-default btn-sm" name={`${name}_month`} aria-label={`${label} : ${t('month')}`} defaultValue={month}>
        {Array.from({ length: 12 }, (_, index) => (
          <option key={index} value={String(index + 1).padStart(2, '0')}>
            {formatDate(calendarDate(2000, index + 1, 1), locale, ['shortMonth'])}
          </option>
        ))}
      </select>
      <select className="btn btn-default btn-sm" name={`${name}_year`} aria-label={`${label} : ${t('year')}`} defaultValue={year}>
        {Array.from({ length: last - first + 1 }, (_, index) => (
          <option key={index}>{first + index}</option>
        ))}
      </select>
    </>
  );
}

function Legends({ navigation: { typeLegend, iconLegend } }: { navigation: Navigation }) {
  return [typeLegend && <TypeLegend key="types" types={typeLegend} />, iconLegend && <IconLegend key="icons" icons={iconLegend} />].map(
    (legend, index) =>
      legend && (
        <div key={index} className="pleine center">
          <div className="col-lg-3 col-md-4 col-sm-6 col-xs-12">{legend}</div>
        </div>
      ),
  );
}

/** Lit « from_year » et « from_month », comme dans l'ancienne version. */
function monthParam(query: URLSearchParams, name: string): string | null {
  const [year, month] = [Number(query.get(`${name}_year`)), Number(query.get(`${name}_month`))];
  return year > 0 && month >= 1 && month <= 12 ? calendarDate(year, month, 1).slice(0, 7) : null;
}

function yearUrl(view: string, selection: URLSearchParams, from: string, to: string): string {
  const query = new URLSearchParams(selection);
  for (const [name, value] of Object.entries({ from, to })) {
    const [year = '', month = ''] = value.split('-');
    query.set(`${name}_month`, month);
    query.set(`${name}_year`, year);
  }
  return `/${view}?${query}`;
}

function monthsBetween(from: string, to: string): CalendarDate[] {
  const [first, last] = [dateParts(`${from}-01`), dateParts(`${to}-01`)];
  const count = (last.year - first.year) * 12 + last.month - first.month + 1;
  return Array.from({ length: Math.max(0, count) }, (_, index) => addMonths(`${from}-01`, index));
}
