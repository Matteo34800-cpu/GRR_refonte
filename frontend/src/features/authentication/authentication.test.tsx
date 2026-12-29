import { screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';

import { alice, renderApp, session as aSession, withConfig } from '../../shared/test/renderApp';
import * as session from './session';

const openPage = vi.spyOn(session, 'openPage').mockImplementation(() => undefined);

const withUser = aSession({ user: alice });

beforeEach(() => {
  openPage.mockClear();
  sessionStorage.clear();
});

async function submitLogin() {
  await userEvent.type(await screen.findByLabelText('login'), 'alice');
  await userEvent.type(screen.getByLabelText('pwd'), 'secret');
  await userEvent.click(screen.getByRole('button', { name: 'connect' }));
}

test('après la connexion, ouvre la page demandée', async () => {
  const { fetchMock } = renderApp('/login?url=%2Fjour%3Farea%3D1', { 'POST /api/login': { body: withUser } });

  await submitLogin();

  await waitFor(() => expect(openPage).toHaveBeenCalledWith('/jour?area=1'));
  const sent = fetchMock.mock.calls.find(([url]) => url === '/api/login')?.[1]?.body;
  expect(JSON.parse(String(sent))).toEqual({ login: 'alice', password: 'secret' });
});

test('affiche la raison du refus', async () => {
  renderApp('/login', { 'POST /api/login': { status: 401, body: { error: 'wrong_pwd', params: {} } } });

  await submitLogin();

  expect(await screen.findByText('echec_connexion_GRR wrong_pwd')).toBeVisible();
  expect(openPage).not.toHaveBeenCalled();
});

test('se connecte en un clic avec le compte de démo', async () => {
  const { fetchMock } = renderApp('/login?url=%2Fjour', { 'POST /api/login': { body: { user: alice } } });

  await userEvent.click(await screen.findByRole('button', { name: /Compte de démo/ }));

  await waitFor(() => expect(openPage).toHaveBeenCalledWith('/jour'));
  const sent = fetchMock.mock.calls.find(([url]) => url === '/api/login')?.[1]?.body;
  expect(JSON.parse(String(sent))).toMatchObject({ login: 'ALICE' });
});

test.each([
  [null, '/'],
  ['/jour?area=1', '/jour?area=1'],
  ['./semaine', '/semaine'],
  ['https://pirate.example/jour', '/'],
  ['//pirate.example', '/'],
  ['javascript:alert(1)', '/'],
])('ne revient que vers une page de l’application : %s', (url, expected) => {
  expect(session.safeReturnPath(url)).toBe(expected);
});

test('demande la connexion quand elle est obligatoire', async () => {
  renderApp('/jour?area=2');

  await waitFor(() => expect(openPage).toHaveBeenCalledWith('/login?url=%2Fjour%3Farea%3D2'));
});

test('laisse entrer les visiteurs quand la connexion est facultative', async () => {
  renderApp('/jour', withConfig({ authenticationRequired: false }));

  expect(await screen.findByRole('link', { name: 'connect' })).toHaveAttribute('href', '/login');
  expect(openPage).not.toHaveBeenCalled();
});

test('se déconnecte depuis le bandeau', async () => {
  renderApp('/jour', { 'GET /api/me': { body: withUser }, 'POST /api/logout': { body: { redirectUrl: null } } });

  await userEvent.click(await screen.findByRole('button', { name: 'Alice Martin' }));
  await userEvent.click(screen.getByText('disconnect'));

  await waitFor(() => expect(openPage).toHaveBeenCalledWith('/deconnexion'));
});

test('change la langue depuis le bandeau', async () => {
  renderApp('/jour', withConfig({ authenticationRequired: false }));

  await userEvent.click(await screen.findByText('English'));

  expect(await screen.findByRole('link', { name: 'Sign in' })).toBeVisible();
});

test('le bandeau ne montre que les liens permis', async () => {
  const permissions = { administrate: true, search: false, requestBooking: false, myConnections: false, myBookings: false };
  renderApp('/jour', { 'GET /api/me': { body: aSession({ user: alice, permissions, connectedUsers: 1 }) } });

  expect(await screen.findByRole('link', { name: 'admin' })).toBeVisible();
  expect(screen.getByRole('link', { name: '1one_connected' })).toBeVisible();
  expect(screen.queryByRole('link', { name: 'report' })).toBeNull();
});
