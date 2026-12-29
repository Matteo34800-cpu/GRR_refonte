import { screen, waitFor } from '@testing-library/react';

import { alice, renderApp, session, withConfig } from '../../shared/test/renderApp';
import { singleSignOnUrl } from './singleSignOn';

const cas = { label: 'authentification_CAS', isCas: true, isOptional: false };

afterEach(() => sessionStorage.clear());

test('la page de connexion propose la connexion unique et garde la page demandée', async () => {
  renderApp('/login?url=%2Fjour%3Farea%3D1&refus=importation_impossible', withConfig({ singleSignOn: cas }));
  expect(await screen.findByRole('link', { name: 'authentification_CAS' })).toHaveAttribute('href', '/api/sso/login?url=%2Fjour%3Farea%3D1');
  expect(screen.getByRole('alert')).toHaveTextContent('echec_connexion_GRR importation_impossible');
});

test("un lien ne peut pas écrire son propre message sur la page de connexion", async () => {
  renderApp('/login?refus=Appelez+le+0123');
  expect(await screen.findByRole('alert')).toHaveTextContent(/^echec_connexion_GRR$/);
});

test("l'accueil n'essaie la connexion unique qu'une fois", async () => {
  sessionStorage.setItem('single_sign_on_attempted', '1');
  const { fetchMock } = renderApp('/', withConfig({ singleSignOn: cas, authenticationRequired: false }));
  await waitFor(() => expect(fetchMock).toHaveBeenCalledWith(expect.stringContaining('/api/planning/home'), expect.anything()));
});

test('adresse de la connexion unique', () => {
  expect(singleSignOnUrl(null)).toBe('/api/sso/login');
  expect(singleSignOnUrl(null, true)).toBe('/api/sso/login?silent=1');
});

test('le portail remplace la déconnexion', async () => {
  renderApp('/page?pageaffiche=cgu', { 'GET /api/me': { body: session({ user: alice, signOut: { isOffered: false, portalUrl: 'https://portail.fr' } }) } });
  expect(await screen.findByText('Portail_accueil')).toHaveAttribute('href', 'https://portail.fr');
  expect(screen.queryByText('disconnect')).not.toBeInTheDocument();
});
