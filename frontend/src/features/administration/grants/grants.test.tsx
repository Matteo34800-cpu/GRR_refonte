import { screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';

import { alice, renderApp, session, type FakeApi } from '../../../shared/test/renderApp';
import type { GrantHolders, GrantPlace } from './api';

const area = { id: 1, name: 'Étage', site: null };
const rooms: GrantPlace[] = [
  { id: 7, name: 'Salle Mars', area },
  { id: 8, name: 'Salle Vénus', area },
];
const holders: GrantHolders = {
  people: [
    { login: 'ALICE', name: 'Martin Alice', group: null },
    { login: 'BOB', name: 'Petit Bob', group: 'Équipe' },
  ],
  availablePeople: [
    { login: 'CLEO', name: 'Roy Cléo' },
    { login: 'DAN', name: 'Sol Dan' },
  ],
  groups: [4],
  availableGroups: [{ id: 4, name: 'Équipe' }],
};

const renderAdmin = (page: string, responses: FakeApi) =>
  renderApp(`/admin/admin.php?p=${page}`, {
    'GET /api/me': { body: session({ user: alice }) },
    'GET /api/admin/menu': { body: { pages: ['admin_right', 'admin_groupe'], pendingAccountRequests: 0, version: '' } },
    ...responses,
  });

const sentBody = (fetchMock: ReturnType<typeof renderApp>['fetchMock'], method: string) =>
  JSON.parse(String(fetchMock.mock.calls.find(([, init]) => init?.method === method)?.[1]?.body)) as unknown;

test('donner la gestion de toutes les ressources d’un domaine', async () => {
  const { fetchMock } = renderAdmin('admin_right&p_id_area=1', {
    'GET /api/admin/grants/room-management': { body: rooms },
    'GET /api/admin/grants/room-management/holders?places=7,8': { body: holders },
    'PUT /api/admin/grants/room-management/people': { body: null },
  });
  const card = within(await screen.findByRole('form', { name: 'admin_user' }));
  const [available, selected] = [card.getByRole('listbox', { name: 'admin_dual_utilisateurs_dispo' }), card.getByRole('listbox', { name: 'admin_dual_utilisateurs_select' })];
  expect(within(selected).getByRole('option', { name: 'Petit Bob (Équipe)' })).toBeDisabled();

  await userEvent.type(card.getByRole('textbox', { name: 'admin_dual_filtrer : admin_dual_utilisateurs_dispo' }), 'roy');
  await userEvent.click(card.getByRole('button', { name: 'admin_dual_tout_ajouter' }));
  expect(within(available).queryByRole('option')).toBeNull();
  await userEvent.selectOptions(selected, 'Martin Alice');
  expect(within(selected).queryByRole('option', { name: 'Martin Alice' })).toBeNull();

  await userEvent.click(card.getByRole('button', { name: 'save' }));
  await waitFor(() => expect(sentBody(fetchMock, 'PUT')).toEqual({ places: [7, 8], logins: ['CLEO'] }));
});

test('les membres d’un groupe administrateur ne sont modifiables que par un administrateur', async () => {
  renderAdmin('admin_groupe_edit&p_idgroupe=4', {
    'GET /api/admin/groups/4': {
      body: { name: 'Équipe', description: '', isArchived: false, members: ['BOB'], people: [{ login: 'BOB', name: 'Petit Bob', isActive: false }], canChangeMembers: false },
    },
  });
  expect(await screen.findByRole('option', { name: 'Petit Bob (BOB) - groupe_membre_inactif' })).toBeInTheDocument();
  expect(screen.getByRole('listbox', { name: 'groupe_membres' })).toBeDisabled();
});
