import { screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';

import { alice, renderApp, session } from '../../shared/test/renderApp';
import type { Report, ReportForm } from './api';

const form: ReportForm = { start: '2026-12-29', end: '2027-01-28', hasSites: false, customFields: [{ id: 4, name: 'Classe (Bâtiment A)' }] };
const report: Report = {
  count: 2,
  entries: [
    {
      id: 7, site: '', area: 'Bâtiment A', room: 'Salle Vénus', roomDescription: '', usesPeriods: false, type: 'Cours', moderation: 'pending', customFields: ['Tle S'],
      start: { date: '2026-12-30', time: '10:00' }, end: { date: '2026-12-30', time: '11:00' }, updated: { date: '2026-12-29', time: '09:00' },
      duration: [{ unit: 'hours', count: 1 }], startsAt: 1, endsAt: 3601, updatedAt: 0, details: { title: '[b]Physique[/b]', description: '', beneficiary: 'Bob Martin' },
    },
    {
      id: 8, site: '', area: 'Bâtiment A', room: 'Salle Mars', roomDescription: '', usesPeriods: false, type: 'Cours', moderation: null, customFields: [''],
      start: { date: '2026-12-31', time: '10:00' }, end: { date: '2026-12-31', time: '11:00' }, updated: { date: '2026-12-29', time: '09:00' },
      duration: [{ unit: 'hours', count: 1 }], startsAt: 2, endsAt: 3602, updatedAt: 0, details: null,
    },
  ],
  summaries: [
    {
      countsPeriods: false, columns: [{ area: 'Bâtiment A', room: 'Salle Vénus' }], lines: [{ label: 'BOB', cells: [{ count: 1, amount: 1.5 }], total: { count: 1, amount: 1.5 } }],
      totals: [{ count: 1, amount: 1.5 }], grandTotal: { count: 1, amount: 1.5 },
    },
  ],
};

test('cherche avec les critères choisis, gardés dans l’adresse', async () => {
  const { fetchMock } = renderApp('/report?champ[]=descr&type_recherche[]=0&texte[]=annulé&condition_et_ou=OR', {
    'GET /api/me': { body: session({ user: alice }) },
    'GET /api/report/form': { body: form },
    'POST /api/report': { body: report },
  });

  await userEvent.selectOptions(await screen.findByLabelText('choose 2'), 'Classe (Bâtiment A)');
  await userEvent.type(screen.getByLabelText('Texte 2'), 'Tle');
  await userEvent.click(screen.getByLabelText('report_and_summary'));
  await userEvent.selectOptions(screen.getByLabelText(/^summarize_by/), 'type');
  await userEvent.click(screen.getByRole('button', { name: 'submit' }));

  expect(await screen.findByText('2 entries_found')).toBeVisible();
  const call = fetchMock.mock.calls.find(([url, options]) => url === '/api/report' && options?.method === 'POST');
  expect(JSON.parse(call?.[1]?.body as string)).toEqual({
    start: '2026-12-29', end: '2027-01-28', matchesAll: false, listsEntries: true, groupBy: 'type',
    conditions: [{ field: 'description', contains: false, text: 'annulé' }, { field: 'custom4', contains: true, text: 'Tle' }],
  });
  const [entries, summary] = screen.getAllByRole('table');
  expect(within(entries!).getByRole('link', { name: 'Physique' })).toHaveAttribute('href', '/vuereservation?id=7');
  expect(within(entries!).getAllByText('*****')).toHaveLength(3);
  expect(within(summary!).getAllByText('(1) 1.50')).toHaveLength(4);
  expect(screen.getByLabelText('choose 1')).toHaveValue('description');
});
