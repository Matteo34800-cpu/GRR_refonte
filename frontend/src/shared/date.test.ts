import { calendarDate, daysInMonth, isoWeek, longDate, weekday } from './date';

test.each([
  ['2026-12-29', 53],
  ['2027-01-01', 53],
  ['2027-01-04', 1],
  ['2024-12-30', 1],
  ['2026-06-15', 25],
])('numéro de semaine du %s', (date, week) => {
  expect(isoWeek(date)).toBe(week);
});

test('passe d’un mois ou d’une année à l’autre', () => {
  expect(calendarDate(2026, 13, 1)).toBe('2027-01-01');
  expect(calendarDate(2026, 0, 1)).toBe('2025-12-01');
  expect([daysInMonth(2028, 2), daysInMonth(2026, 12)]).toEqual([29, 31]);
  expect(weekday('2026-12-27')).toBe(0);
});

test('écrit la date en toutes lettres dans la langue choisie', () => {
  expect(longDate('2026-12-01', 'fr-fr')).toBe('mardi 01 décembre 2026');
  expect(longDate('2026-12-29', 'en-gb')).toBe('Tuesday 29 December 2026');
});
