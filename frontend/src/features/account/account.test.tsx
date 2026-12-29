import { screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';

import { alice, renderApp, session } from '../../shared/test/renderApp';

const preferences = { listType: 'list', site: -1, area: 1, room: -2, theme: '', locale: '' };
const profile = { lastName: 'Martin', firstName: 'Alice', email: 'alice@example.test', mobilePhone: '', landlinePhone: '', preferences };
const allowed = { name: true, email: true, phones: true, password: true, listType: true, places: true, theme: true, locale: true };
const account = {
  ...profile,
  login: 'ALICE',
  status: 'utilisateur',
  can: allowed,
  emailIsRequired: false,
  passwordRules: { length: 4, lowercase: 0, uppercase: 0, digits: 0, special: 0, refusesCommon: false },
  themes: [{ id: 'vert', name: 'Verdoyant' }],
  sites: null,
  areas: [
    { id: 1, name: 'Salles', isRestricted: false, site: null, rooms: [{ id: 5, name: 'Salle 5' }] },
    { id: 2, name: 'Véhicules', isRestricted: true, site: null, rooms: [{ id: 8, name: 'Kangoo' }] },
  ],
};
const signedIn = (changes = {}, permissions = {}) => ({ body: session({ user: { ...alice, ...changes }, permissions: { ...session().permissions, ...permissions } }) });
const sent = ({ fetchMock }: ReturnType<typeof renderApp>, method: string) =>
  fetchMock.mock.calls.filter(([, init]) => init?.method === method).map(([url, init]) => [url, JSON.parse((init?.body as string | undefined) ?? 'null') as unknown]);

it('enregistre le profil et les préférences', async () => {
  const page = renderApp('/account', { 'GET /api/me': signedIn(), 'GET /api/account': { body: account }, 'PUT /api/account': { body: null } });
  const phone = await screen.findByLabelText('telephone_mobile');

  await userEvent.type(phone, '0601020304');
  await userEvent.selectOptions(screen.getByLabelText('default_area'), 'Véhicules (restricted)');
  await userEvent.selectOptions(screen.getByLabelText('default_room'), 'Kangoo display_week');
  await userEvent.click(screen.getByRole('button', { name: 'save' }));

  expect(await screen.findByText('message_records')).toBeVisible();
  expect(sent(page, 'PUT')).toEqual([['/api/account', { ...profile, mobilePhone: '0601020304', preferences: { ...preferences, area: 2, room: 8 } }]]);
});

it("n'envoie pas un nouveau mot de passe sans l'actuel", async () => {
  const page = renderApp('/account', { 'GET /api/me': signedIn(), 'GET /api/account': { body: account } });

  await userEvent.type(await screen.findByLabelText('new_pwd1'), 'nouveau');
  await userEvent.type(screen.getByLabelText('new_pwd2'), 'nouveau');
  await userEvent.click(screen.getByRole('button', { name: 'save' }));

  expect(screen.getByText('compte_ancien_mdp_requis')).toBeVisible();
  expect(sent(page, 'PUT')).toEqual([]);
});

it('bloque les champs que la personne ne peut pas changer', async () => {
  renderApp('/account', { 'GET /api/me': signedIn(), 'GET /api/account': { body: { ...account, can: { ...allowed, name: false, password: false, places: false } } } });

  expect(await screen.findByLabelText('last_name')).toBeDisabled();
  expect(screen.getByText('user_change_pwd_interdit')).toBeVisible();
  expect(screen.queryByLabelText('default_area')).toBeNull();
});

it('impose de changer un mot de passe trop faible', async () => {
  const page = renderApp('/jour', { 'GET /api/me': signedIn({ mustChangePassword: true }), 'GET /api/account': { body: account }, 'PUT /api/account/password': { body: null } });

  expect(await screen.findByText('user_change_pwd_obligatoire')).toBeVisible();
  await userEvent.type(await screen.findByLabelText('old_pwd'), 'ancien');
  await userEvent.type(screen.getByLabelText('new_pwd1'), 'nouveau');
  await userEvent.type(screen.getByLabelText('new_pwd2'), 'nouveau');
  await userEvent.click(screen.getByRole('button', { name: 'save' }));

  expect(await screen.findByText('update_pwd_succeed')).toBeVisible();
  expect(sent(page, 'PUT')).toEqual([['/api/account/password', { current: 'ancien', new: 'nouveau' }]]);
});

it('liste les réservations à venir, puis toutes', async () => {
  const moment = { date: '2027-01-04', time: '09:00' };
  const booking = { id: 3, start: moment, duration: [{ count: 1, unit: 'hours' }], area: 'Salles', room: 'Salle 5', roomDescription: '', title: 'Réunion', description: '', type: 'Cours', updated: moment, state: 'upcoming', isDeleted: false };
  renderApp('/account?pc=mesreservations', {
    'GET /api/me': signedIn({}, { myBookings: true }),
    'GET /api/account/bookings': { body: [booking] },
    'GET /api/account/bookings?all=1': { body: [{ ...booking, id: 2, title: 'Annulée', state: 'past', isDeleted: true }, booking] },
  });

  expect(await screen.findByRole('link', { name: 'Réunion' })).toHaveAttribute('href', '/vuereservation?id=3');
  expect(screen.queryByRole('link', { name: 'Mes connexions' })).toBeNull();
  await userEvent.click(screen.getByLabelText('resas_toutes'));

  expect(within((await screen.findByText('Annulée')).closest('tr')!).getByLabelText('Supprimée')).toBeVisible();
  expect(screen.getByText('2 entries_found')).toBeVisible();
});

it('active la double authentification avec un code', async () => {
  const state = { isActive: false, isMandatory: false, isChosen: false, canReceiveCode: true, email: 'al***@example.test', codeLength: 6, validityMinutes: 15, trustDays: 30, devices: [] };
  const page = renderApp('/account?pc=doubleauth', {
    'GET /api/me': signedIn({}, { twoFactor: true }),
    'GET /api/account/two-factor': { body: state },
    'POST /api/account/two-factor/code': { body: null },
    'POST /api/account/two-factor': { body: null },
  });

  await userEvent.click(await screen.findByRole('button', { name: 'double_auth_utiliser double_auth_methode_mail' }));
  await userEvent.type(await screen.findByLabelText('double_auth_code'), '123456');
  await userEvent.click(screen.getByRole('button', { name: 'double_auth_valider' }));

  expect(await screen.findByText('message_records')).toBeVisible();
  expect(sent(page, 'POST')).toContainEqual(['/api/account/two-factor', { code: '123456' }]);
});
