import { screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';

import { alice, renderApp, session, withConfig } from '../../shared/test/renderApp';

beforeEach(() => sessionStorage.clear());

const page = { 'GET /api/pages/cgu': { body: { title: 'CGU', html: '<b>Règles</b>' } }, 'GET /api/pages/popup': { body: { title: 'Information', html: 'Fermé lundi' } } };

test('affiche une page et les liens de l’administrateur', async () => {
  renderApp('/page?pageaffiche=cgu', {
    ...page,
    'GET /api/me': { body: session({ headerLinks: [{ label: 'Aide', url: 'https://aide.test', opensNewTab: true }] }) },
  });

  expect(await screen.findByRole('heading', { name: 'CGU' })).toBeVisible();
  expect(screen.getByText('Règles')).toBeVisible();
  expect(screen.getByRole('link', { name: 'Aide' })).toHaveAttribute('target', '_blank');
});

test('montre l’annonce jusqu’à ce qu’elle soit validée', async () => {
  const { fetchMock } = renderApp('/page?pageaffiche=cgu', {
    ...page,
    'GET /api/me': { body: session({ user: alice, hasAnnouncement: true }) },
    'POST /api/pages/popup/dismissal': { body: {} },
  });

  expect(await screen.findByText('Fermé lundi')).toBeVisible();
  await userEvent.click(screen.getByRole('button', { name: 'Valider et ne plus me rappeler' }));

  await waitFor(() => expect(screen.queryByText('Fermé lundi')).toBeNull());
  expect(fetchMock).toHaveBeenCalledWith('/api/pages/popup/dismissal', expect.objectContaining({ method: 'POST' }));
});

test('écrit à l’administrateur sans montrer son adresse', async () => {
  const { fetchMock } = renderApp('/contact?cible=contact_administrateur&type_cible=identifiant:non', {
    ...withConfig({ company: 'Lycée A & B' }),
    'GET /api/contact': { body: { webmasterName: 'Webmestre', sender: { name: 'Alice Martin', email: 'alice@example.test' } } },
    'POST /api/contact': { body: {} },
  });

  await userEvent.type(await screen.findByLabelText('Objet_du_message'), 'Clé');
  await userEvent.type(screen.getByLabelText('Votre message'), 'Perdue');
  await userEvent.click(screen.getByRole('button', { name: 'submit' }));

  expect(await screen.findByRole('status')).toHaveTextContent('Votre message a été envoyé !');
  const call = fetchMock.mock.calls.find(([, options]) => options?.method === 'POST');
  expect(JSON.parse(call?.[1]?.body as string)).toEqual({
    target: 'contact_administrateur', isAccount: false, replyTo: 'alice@example.test', subject: 'Clé', message: 'Perdue',
  });
});
