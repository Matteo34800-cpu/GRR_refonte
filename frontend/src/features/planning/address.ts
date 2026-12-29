import { useSearchParams } from 'react-router';

import { calendarDate, dateParts, type CalendarDate } from '../../shared/date';

/** Adresse d'une page liée à un jour, avec les noms de paramètres de l'ancienne version. */
export function dayUrl(page: string, date: CalendarDate, params: Record<string, string | number>): string {
  const query = new URLSearchParams({
    ...Object.fromEntries(Object.entries(dateParts(date)).map(([name, value]) => [name, String(value).padStart(2, '0')])),
    ...Object.fromEntries(Object.entries(params).map(([name, value]) => [name, String(value)])),
  });
  return `/${page}?${query}`;
}

/** Lit l'adresse d'un planning. Les anciens liens peuvent contenir « room=0 » quand aucune ressource n'est choisie. */
export function usePlanningAddress() {
  const [query] = useSearchParams();
  const selection = new URLSearchParams();
  for (const name of ['room', 'area', 'id_site']) {
    const value = Number(query.get(name));
    if (value > 0) {
      selection.set(name, String(value));
    }
  }
  const site = Number(query.get('site'));
  if (site > 0) {
    selection.set('id_site', String(site));
  }
  const [year, month, day] = ['year', 'month', 'day'].map((name) => Number(query.get(name)));

  return {
    selection,
    // Les liens vers un mois n'ont pas toujours de jour
    date: year && month ? calendarDate(year, month, day || 1) : null,
    isPrinted: query.get('pview') === '1',
    canGoBack: query.get('precedent') === '1',
  };
}
