import { screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';

import { alice, renderApp, session, type FakeApi } from '../../../shared/test/renderApp';

const details = {
  lastName: 'Dupont', firstName: 'Émile', email: 'emile@example.org', mobilePhone: '', landlinePhone: '', status: 'utilisateur', isActive: true, isLocal: true, mustChangePassword: false, refusesMails: false, comment: '',
  preferences: { listType: 'item', site: -1, area: -1, room: -1, theme: '', locale: '' },
};
const choices = {
  groups: [{ id: 1, name: 'Équipe' }],
  statuses: ['visiteur', 'utilisateur'],
  themes: [],
  passwordRules: { length: 8, lowercase: 0, uppercase: 0, digits: 0, special: 0, refusesCommon: false },
  sites: null,
  areas: [{ id: 3, name: 'Salles', isRestricted: true, site: null, rooms: [{ id: 7, name: 'Bleue' }] }],
};
const row = (login: string, canEdit: boolean) => ({ login, name: login, email: '', privileges: ['area', 'mails'], status: 'visiteur', isActive: true, isLocal: true, canEdit, canDelete: canEdit });

const renderAdmin = (page: string, responses: FakeApi) =>
  renderApp(`/admin/admin.php?p=${page}`, {
    'GET /api/me': { body: session({ user: alice }) },
    'GET /api/admin/menu': { body: { pages: ['admin_user', 'admin_user_demandes'], pendingAccountRequests: 1, version: '5' } },
    ...responses,
  });
const sent = (fetchMock: ReturnType<typeof renderApp>['fetchMock'], method: string) => JSON.parse(String(fetchMock.mock.calls.find(([, init]) => init?.method === method)?.[1]?.body)) as unknown;

test('une action groupée ne vise que les comptes modifiables', async () => {
  const { fetchMock } = renderAdmin('admin_user', { 'GET /api/admin/users': { body: [row('CHEF', false), row('EMILE', true)] }, 'POST /api/admin/users/bulk': { body: { count: 1 } } });

  await userEvent.selectOptions(await screen.findByRole('combobox', { name: 'admin_user_action_groupee' }), 'admin_user_rendre_inactif');
  await userEvent.click(screen.getByRole('button', { name: 'admin_appliquer' }));
  expect(await screen.findByText('Sélectionnez au moins un utilisateur.')).toBeVisible();

  expect(screen.queryByRole('link', { name: 'CHEF' })).toBeNull();
  await userEvent.click(within(screen.getByRole('table')).getByRole('checkbox', { name: 'admin_user_tout_selectionner' }));
  await userEvent.click(screen.getByRole('button', { name: 'admin_appliquer' }));

  expect(await screen.findByText('1 utilisateur(s) traité(s).')).toBeVisible();
  expect(sent(fetchMock, 'POST')).toEqual({ action: 'deactivate', logins: ['EMILE'] });
  expect(screen.getByRole('checkbox', { name: 'EMILE' })).not.toBeChecked();
});

test('un nouveau mot de passe devra être changé', async () => {
  const user = {
    details, choices, groups: [], isSelf: false, hasTwoFactor: false,
    privileges: { sites: [], bookableRooms: [], areas: [{ name: 'Salles', isRestricted: true, administers: true, hasAccess: false, managesAllRooms: true, managedRooms: ['Bleue'], notifiedRooms: [] }] },
  };
  const { fetchMock } = renderAdmin('admin_user_modify&p_user_login=EMILE', { 'GET /api/admin/users/EMILE': { body: user }, 'PUT /api/admin/users/EMILE': { body: null } });

  expect(await screen.findByText('administrateur_du_domaine')).toBeVisible();
  expect(screen.queryByText('pas_de_privileges')).toBeNull();
  await userEvent.type(screen.getByLabelText('pwd'), 'Secret-42');
  await userEvent.click(screen.getByRole('button', { name: 'save' }));
  expect(await screen.findByText('wrong_pwd2')).toBeVisible();

  expect(screen.getByRole('checkbox', { name: 'user_change_pwd_connexion' })).toBeChecked();
  await userEvent.type(screen.getByLabelText('confirm_pwd'), 'Secret-42');
  await userEvent.selectOptions(screen.getByLabelText('default_area'), 'Salles (restricted)');
  await userEvent.selectOptions(screen.getByLabelText('default_room'), 'Bleue display_week');
  await userEvent.click(screen.getByRole('button', { name: 'save' }));

  await waitFor(() =>
    expect(sent(fetchMock, 'PUT')).toEqual(
      expect.objectContaining({ password: 'Secret-42', mustChangePassword: true, groups: [], preferences: { ...details.preferences, area: 3, room: 7 } }),
    ),
  );
  await waitFor(() => expect(screen.getByLabelText('pwd')).toHaveValue(''));
});

test('une demande est acceptée avec un autre identifiant, ou refusée', async () => {
  const request = { id: 4, suggestedLogin: 'NEANT.ZOE', lastName: 'Néant', firstName: 'Zoé', email: 'zoe@example.org', phone: '', comment: '', receivedOn: '2026-01-02' };
  const { fetchMock } = renderAdmin('admin_user_demandes', {
    'GET /api/admin/account-requests': { body: { defaultStatus: 'visiteur', requests: [request] } },
    'POST /api/admin/account-requests/4/accept': { body: null },
    'POST /api/admin/account-requests/4/refuse': { body: null },
  });

  const login = await screen.findByRole('textbox', { name: 'login_name' });
  expect(screen.getByText('02/01/2026')).toBeVisible();
  await userEvent.clear(login);
  await userEvent.type(login, 'ZOE');
  await userEvent.selectOptions(screen.getByRole('combobox', { name: 'statut' }), 'statut_user');
  await userEvent.click(screen.getByRole('button', { name: 'admin_user_demandes_accepter' }));
  await waitFor(() => expect(sent(fetchMock, 'POST')).toEqual({ login: 'ZOE', status: 'utilisateur' }));

  await userEvent.click(screen.getByRole('button', { name: 'admin_user_demandes_refuser' }));
  await userEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'admin_user_demandes_refuser' }));
  await waitFor(() => expect(fetchMock.mock.calls.some(([url]) => String(url).endsWith('/4/refuse'))).toBe(true));
});
