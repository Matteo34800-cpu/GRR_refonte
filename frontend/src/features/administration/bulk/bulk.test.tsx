import { fireEvent, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';

import { alice, renderApp, session, type FakeApi } from '../../../shared/test/renderApp';

const renderAdmin = (page: string, responses: FakeApi) =>
  renderApp(`/admin/admin.php?p=${page}`, {
    'GET /api/me': { body: session({ user: alice }) },
    'GET /api/admin/menu': { body: { pages: [page], pendingAccountRequests: 0, version: '5' } },
    ...responses,
  });
type FetchMock = ReturnType<typeof renderApp>['fetchMock'];
const sent = (fetchMock: FetchMock) => fetchMock.mock.calls.filter(([, init]) => init?.method === 'POST').map(([url, init]) => [url, JSON.parse(String(init?.body)) as unknown]);

const type = (letter: string) => ({ letter, name: `Type ${letter}` });
const choices = {
  firstDay: '2027-01-04',
  lastDay: '2027-01-10',
  people: [{ login: 'ALICE', name: 'Martin Alice' }],
  defaultBeneficiary: 'ALICE',
  areas: [
    { id: 1, name: 'Salles', usesPeriods: false, periods: [], openingTime: '08:00', types: [type('A'), type('B')], rooms: [{ id: 10, name: 'Mercure' }, { id: 11, name: 'Vénus' }] },
    { id: 2, name: 'Gymnases', usesPeriods: true, periods: ['M1', 'M2'], openingTime: '08:00', types: [type('B')], rooms: [{ id: 20, name: 'Stade' }] },
  ],
};

test('réserver en bloc se fait étape par étape', async () => {
  const { fetchMock } = renderAdmin('admin_reservation_bloc', { 'GET /api/admin/bulk-booking': { body: choices }, 'POST /api/admin/bulk-booking': { body: { created: 2, deleted: 1 } } });
  const next = () => userEvent.click(screen.getByRole('button', { name: 'next' }));

  await userEvent.click(await screen.findByRole('checkbox', { name: 'Salles' }));
  await next();
  await userEvent.type(screen.getByRole('textbox', { name: /namebooker/ }), 'Travaux');
  await userEvent.selectOptions(screen.getByRole('combobox', { name: /^type/ }), 'A');
  await userEvent.click(screen.getByRole('checkbox', { name: 'Vénus' }));
  await next();
  expect(screen.getByLabelText('admin_reservation_bloc_debut')).toHaveValue('08:00');
  fireEvent.change(screen.getByLabelText('admin_reservation_bloc_fin'), { target: { value: '10:00' } });
  await userEvent.click(screen.getByRole('checkbox', { name: 'mardi 05 janvier 2027' }));
  await userEvent.click(screen.getByRole('button', { name: 'admin_reservation_bloc_valider_resa' }));
  await userEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'YES' }));

  expect(await screen.findByText('admin_reservation_bloc_resultat_creees')).toHaveTextContent('2');
  expect(sent(fetchMock)).toEqual([
    ['/api/admin/bulk-booking', expect.objectContaining({ isDeletion: false, rooms: [11], days: ['2027-01-05'], startTime: '08:00', endTime: '10:00', title: 'Travaux', type: 'A', beneficiary: 'ALICE' })],
  ]);
  await userEvent.click(screen.getByRole('button', { name: 'admin_reservation_bloc_nouvelle' }));
  expect(screen.getByRole('checkbox', { name: 'Salles' })).not.toBeChecked();
});

test('des domaines de types différents n’ont que la journée entière', async () => {
  renderAdmin('admin_reservation_bloc', { 'GET /api/admin/bulk-booking': { body: choices } });
  await userEvent.click(await screen.findByRole('radio', { name: 'admin_reservation_bloc_action_suppression' }));
  await userEvent.click(screen.getByRole('checkbox', { name: 'admin_reservation_bloc_tout_cocher' }));
  await userEvent.click(screen.getByRole('button', { name: 'next' }));
  await userEvent.click(screen.getByRole('checkbox', { name: 'admin_reservation_bloc_tout_cocher' }));
  await userEvent.click(screen.getByRole('button', { name: 'next' }));
  expect(screen.getByText('admin_reservation_bloc_journee_entiere')).toBeVisible();

  await userEvent.click(screen.getByRole('button', { name: 'admin_reservation_bloc_precedent' }));
  await userEvent.click(screen.getByRole('checkbox', { name: 'Mercure' }));
  await userEvent.click(screen.getByRole('checkbox', { name: 'Vénus' }));
  await userEvent.click(screen.getByRole('button', { name: 'next' }));
  expect(screen.getByRole('combobox', { name: 'admin_reservation_bloc_fin' })).toHaveDisplayValue('M2');
});

test('la suppression par dates annonce ce qu’elle va effacer', async () => {
  const { fetchMock } = renderAdmin('admin_delete_entry', {
    'GET /api/admin/bulk-deletion': { body: [{ id: 1, name: 'Salles' }] },
    'POST /api/admin/bulk-deletion/preview': { body: [{ areaId: 1, count: 7 }] },
    'POST /api/admin/bulk-deletion': { body: { deleted: 7 } },
  });
  await userEvent.click(await screen.findByRole('radio', { name: 'admin_delete_entry_mode_apres' }));
  fireEvent.change(screen.getByLabelText('admin_delete_entry_debut'), { target: { value: '2027-02-01' } });
  await userEvent.click(screen.getByRole('checkbox', { name: 'Salles' }));
  await userEvent.click(screen.getByRole('button', { name: 'admin_delete_entry_verifier' }));

  expect(await screen.findByText('admin_delete_entry_debut 01/02/2027')).toBeVisible();
  expect(screen.getAllByText('7')).toHaveLength(2);
  await userEvent.click(screen.getByRole('button', { name: 'admin_delete_entry_supprimer' }));
  const request = { firstDay: '2027-02-01', areas: [1] };
  await waitFor(() => expect(sent(fetchMock)).toEqual([['/api/admin/bulk-deletion/preview', request], ['/api/admin/bulk-deletion', request]]));
  expect(await screen.findByText('admin_delete_entry_resultat')).toBeVisible();
  expect(screen.getByRole('checkbox', { name: 'Salles' })).not.toBeChecked();
});
