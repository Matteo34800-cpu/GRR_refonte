import { screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';

import { alice, renderApp, session, type FakeApi } from '../../../shared/test/renderApp';

const renderAdmin = (page: string, responses: FakeApi) =>
  renderApp(`/admin/admin.php?p=${page}`, {
    'GET /api/me': { body: session({ user: alice }) },
    'GET /api/admin/menu': { body: { pages: ['admin_calend_ignore', 'admin_calend_feries', 'admin_calend_jour_cycle1'], pendingAccountRequests: 0, version: '5' } },
    ...responses,
  });
type FetchMock = ReturnType<typeof renderApp>['fetchMock'];
const sent = (fetchMock: FetchMock) => fetchMock.mock.calls.filter(([, init]) => init?.method === 'PUT').map(([url, init]) => [url, JSON.parse(String(init?.body)) as unknown]);

const calendar = {
  year: 2027, years: [2026, 2027], firstDay: '2027-01-15', lastDay: '2027-02-05', days: ['2027-01-20'], frenchHolidays: ['2027-01-01', '2027-02-02'], publicHolidays: null, schoolHolidays: ['2027-02-03'],
};
const cycle = { firstDay: '2027-01-04', lastDay: '2027-01-17', length: 3, firstNumber: 2, days: { '2027-01-05': '2', '2027-01-06': 'Examen blanc' } };

test('les journées fermées se cochent une à une ou par jour de la semaine', async () => {
  const { fetchMock } = renderAdmin('admin_calend_ignore&p_From_year=2027', {
    'GET /api/admin/calendars/closed?year=2027': { body: calendar },
    'PUT /api/admin/calendars/closed': { body: null },
  });

  expect(await screen.findByRole('checkbox', { name: 'mercredi 20 janvier 2027' })).toBeChecked();
  expect(screen.queryByRole('checkbox', { name: 'jeudi 14 janvier 2027' })).toBeNull();
  await userEvent.click(screen.getByRole('checkbox', { name: 'mardi 19 janvier 2027' }));
  await userEvent.click(within(screen.getByRole('group', { name: 'dimanches' })).getAllByRole('button')[0] as HTMLElement);
  await userEvent.click(within(screen.getByRole('group', { name: 'school_holidays' })).getAllByRole('button')[0] as HTMLElement);
  await userEvent.click(within(screen.getByRole('group', { name: 'mercredis' })).getAllByRole('button')[1] as HTMLElement);
  await userEvent.click(screen.getByRole('button', { name: 'save' }));

  await waitFor(() => expect(sent(fetchMock)).toEqual([['/api/admin/calendars/closed', { year: 2027, days: ['2027-01-17', '2027-01-19', '2027-01-24', '2027-01-31'] }]]));
});

test('les jours fériés français se cochent d’un clic', async () => {
  const { fetchMock } = renderAdmin('admin_calend_feries', {
    'GET /api/admin/calendars/public-holidays': { body: { ...calendar, publicHolidays: [] } },
    'PUT /api/admin/calendars/public-holidays': { body: null },
  });
  await userEvent.click(await screen.findByRole('button', { name: 'vacances_feries_FR' }));
  await userEvent.click(screen.getByRole('button', { name: 'save' }));
  await waitFor(() => expect(sent(fetchMock)).toEqual([['/api/admin/calendars/public-holidays', { year: 2027, days: ['2027-01-20', '2027-02-02'] }]]));
});

test('le calendrier des jours fériés demande de les afficher', async () => {
  renderAdmin('admin_calend_feries', { 'GET /api/admin/calendars/public-holidays': { body: calendar } });
  expect(await screen.findByRole('link', { name: 'admin_calend_feries_activer' })).toHaveAttribute('href', '/admin/admin.php?p=admin_page_reservation#p_show_feries');
});

test('le cycle se recrée après confirmation', async () => {
  const { fetchMock } = renderAdmin('admin_calend_jour_cycle2', { 'GET /api/admin/cycle-days': { body: cycle }, 'PUT /api/admin/cycle-days': { body: null } });
  await userEvent.click(await screen.findByRole('button', { name: 'check_all_thelundis' }));
  await userEvent.click(screen.getByRole('button', { name: 'save' }));
  expect(sent(fetchMock)).toEqual([]);
  await userEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'YES' }));
  await waitFor(() => expect(sent(fetchMock)).toEqual([['/api/admin/cycle-days', { days: ['2027-01-04', '2027-01-05', '2027-01-06', '2027-01-11'] }]]));
});

test('un jour du cycle se renomme', async () => {
  const { fetchMock } = renderAdmin('admin_calend_jour_cycle3', { 'GET /api/admin/cycle-days': { body: cycle }, 'PUT /api/admin/cycle-days/2027-01-06': { body: null } });
  expect(await screen.findByText('R2')).toBeVisible();
  await userEvent.click(screen.getByText('Exa..'));

  const title = await screen.findByRole('textbox', { name: 'Nommer_journee_par_le_titre_suivant' });
  expect(title).toHaveValue('Examen blanc');
  await userEvent.selectOptions(screen.getByRole('combobox', { name: 'nouveau_jour_cycle' }), '3');
  await userEvent.click(screen.getByRole('button', { name: 'save' }));
  await waitFor(() => expect(sent(fetchMock)).toEqual([['/api/admin/cycle-days/2027-01-06', { name: '3' }]]));
});
