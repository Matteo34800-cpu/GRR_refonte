import type { Connection } from './api';

/** Paramètre des textes qui nomment le serveur de base de données. */
export const DBMS = { '%dbsys%': 'mysql' };

export const EMPTY_CONNECTION: Connection = { host: 'localhost', port: 3306, user: '', password: '', database: '', tablePrefix: 'grr' };

/** Fuseaux rangés par région : « Europe/Paris » est dans « Europe ». */
export function groupTimezones(timezones: string[]): [string, string[]][] {
  const regions = new Map<string, string[]>();
  for (const timezone of timezones) {
    const [region = timezone] = timezone.split('/');
    regions.set(region, [...(regions.get(region) ?? []), timezone]);
  }
  return [...regions];
}

/** Fuseau du navigateur s'il est proposé, sinon vide : celui du serveur. */
export function browserTimezone(timezones: string[]): string {
  const { timeZone } = Intl.DateTimeFormat().resolvedOptions();
  return timezones.includes(timeZone) ? timeZone : '';
}
