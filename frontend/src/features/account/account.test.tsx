import { screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';

import type { PasswordRules } from '../../shared/password/rules';
import { renderApp } from '../../shared/test/renderApp';

const passwordRules: PasswordRules = { length: 8, lowercase: 1, uppercase: 1, digits: 2, special: 0, refusesCommon: false };
const bodyOf = (fetchMock: ReturnType<typeof renderApp>['fetchMock'], path: string) =>
  JSON.parse((fetchMock.mock.calls.find(([url, options]) => url === `/api${path}` && options?.method === 'POST')?.[1]?.body as string) ?? 'null') as unknown;

test('le lien reçu par mail permet de choisir un mot de passe', async () => {
  const { fetchMock } = renderApp('/reinitmdp?token=jeton', {
    'GET /api/password-reset': { body: { findsByEmail: false, needsCaptcha: false, validityMinutes: 60, passwordRules } },
    'POST /api/password-reset/account': { body: { login: 'ALICE' } },
    'POST /api/password-reset/password': { body: null },
  });

  await userEvent.type(await screen.findByLabelText('reinit_mdp_nouveau'), 'Secret-1');
  await userEvent.type(screen.getByLabelText('reinit_mdp_confirmation'), 'autre');
  const save = screen.getByRole('button', { name: 'reinit_mdp_valider' });
  expect(save).toBeDisabled();
  expect(screen.getByText('2 pass_x_chs')).toContainElement(screen.getAllByLabelText('non remplie')[0]!);

  await userEvent.type(screen.getByLabelText('reinit_mdp_nouveau'), '2');
  await userEvent.clear(screen.getByLabelText('reinit_mdp_confirmation'));
  await userEvent.type(screen.getByLabelText('reinit_mdp_confirmation'), 'Secret-12');
  await userEvent.click(save);

  expect(await screen.findByText('reinit_mdp_ok')).toBeVisible();
  expect(bodyOf(fetchMock, '/password-reset/password')).toEqual({ token: 'jeton', password: 'Secret-12' });
});

test('une demande de compte n’est envoyée que complète', async () => {
  const { fetchMock } = renderApp('/creationcompte', {
    'GET /api/account-request-form': { body: { needsCaptcha: false, passwordRules } },
    'POST /api/account-request-form': { body: null },
  });

  const send = await screen.findByRole('button', { name: /Envoyer la demande/ });
  await userEvent.click(send);
  expect(screen.getByText('Votre nom est obligatoire')).toBeVisible();
  expect(bodyOf(fetchMock, '/account-request-form')).toBeNull();

  for (const [label, text] of [['Votre nom', 'Martin'], ['Votre prénom', 'Zoé'], ['Votre adresse de courriel', 'zoe@example.test'], [/^Choisissez/, 'Secret-12'], ['Re-saisir mot de passe', 'Secret-12']] as const) {
    await userEvent.type(screen.getByLabelText(label), text);
  }
  await userEvent.click(send);

  await waitFor(() => expect(screen.getByRole('status')).toHaveTextContent('Votre demande a bien été prise en compte'));
  expect(bodyOf(fetchMock, '/account-request-form')).toMatchObject({ lastName: 'Martin', password: 'Secret-12', phone: '' });
  expect(screen.getByLabelText('Votre nom')).toHaveValue('');
});
