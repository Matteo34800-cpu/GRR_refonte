import type { CalendarDate } from '../../shared/date';
import type { Condition, ReportCriteria, ReportForm } from './api';

/** Critères tels qu'on les choisit dans le formulaire. */
export interface ReportChoices {
  start: CalendarDate;
  end: CalendarDate;
  matchesAll: boolean;
  conditions: Condition[];
  content: ReportContent;
  groupBy: string;
}

export type ReportContent = 'entries' | 'summary' | 'both';

const MIN_CONDITIONS = 5;
const contents: Record<string, ReportContent> = { 1: 'entries', 2: 'summary', 3: 'both' };
const fields: Record<string, string> = { site: 'site', area: 'area', room: 'room', type: 'type', name: 'title', descr: 'description', login: 'beneficiary' };
const groups: Record<string, string> = { 6: 'beneficiary', 3: 'title', 5: 'type' };

/** L'adresse garde les paramètres de l'ancienne version : une recherche enregistrée en favori fonctionne toujours. */
export function readAddress(query: URLSearchParams, form: ReportForm): ReportChoices {
  const custom = (name: string) => (/^addon_\d+$/.test(name) ? name.replace('addon_', 'custom') : undefined);
  const texts = query.getAll('texte[]');
  const kinds = query.getAll('type_recherche[]');
  const conditions = query.getAll('champ[]').flatMap((name, index): Condition[] => {
    const field = fields[name] ?? custom(name);
    const text = texts[index] ?? '';
    return field && text !== '' ? [{ field, contains: kinds[index] !== '0', text }] : [];
  });
  const groupBy = query.get('sumby') ?? '';
  return {
    start: readDate(query, 'From') ?? form.start,
    end: readDate(query, 'To') ?? form.end,
    matchesAll: query.get('condition_et_ou') !== 'OR',
    conditions,
    content: contents[query.get('summarize') ?? ''] ?? 'entries',
    groupBy: groups[groupBy] ?? custom(groupBy) ?? 'beneficiary',
  };
}

export function writeAddress(choices: ReportChoices): string {
  const query = new URLSearchParams({ is_posted: 'y' });
  for (const [prefix, date] of [['From', choices.start], ['To', choices.end]] as const) {
    const [year = '', month = '', day = ''] = date.split('-');
    query.set(`${prefix}_day`, day);
    query.set(`${prefix}_month`, month);
    query.set(`${prefix}_year`, year);
  }
  query.set('condition_et_ou', choices.matchesAll ? 'AND' : 'OR');
  for (const { field, contains, text } of choices.conditions.filter((condition) => condition.field && condition.text)) {
    query.append('champ[]', legacyName(fields, field));
    query.append('type_recherche[]', contains ? '1' : '0');
    query.append('texte[]', text);
  }
  query.set('summarize', legacyName(contents, choices.content));
  query.set('sumby', legacyName(groups, choices.groupBy));
  return `/report?${query}`;
}

export function criteriaOf({ start, end, matchesAll, conditions, content, groupBy }: ReportChoices): ReportCriteria {
  return { start, end, matchesAll, conditions, listsEntries: content !== 'summary', groupBy: content === 'entries' ? null : groupBy };
}

/** Deux lignes vides de plus que les conditions remplies. */
export function withEmptyConditions(conditions: Condition[]): Condition[] {
  const missing = Math.max(MIN_CONDITIONS - conditions.length, 2);
  return [...conditions, ...Array.from({ length: missing }, () => ({ field: '', contains: true, text: '' }))];
}

function legacyName(names: Record<string, string>, value: string): string {
  return Object.keys(names).find((name) => names[name] === value) ?? value.replace('custom', 'addon_');
}

function readDate(query: URLSearchParams, prefix: string): CalendarDate | null {
  const [year, month, day] = ['year', 'month', 'day'].map((part) => Number(query.get(`${prefix}_${part}`)));
  return year && month && day ? new Date(Date.UTC(year, month - 1, day)).toISOString().slice(0, 10) : null;
}
