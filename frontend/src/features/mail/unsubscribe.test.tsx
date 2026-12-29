import { screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';

import { renderApp } from '../../shared/test/renderApp';

test('demande confirmation avant de désinscrire', async () => {
  const { fetchMock } = renderApp('/desinscription?token=abc.def', {
    'GET /api/mail-unsubscription?token=abc.def': { body: { email: 'alice@example.test' } },
    'POST /api/mail-unsubscription': { body: {} },
  });

  expect(await screen.findByText('alice@example.test')).toBeVisible();
  await userEvent.click(screen.getByRole('button', { name: 'desinscription_valider' }));

  expect(await screen.findByRole('alert')).toHaveTextContent('desinscription_ok');
  expect(fetchMock).toHaveBeenCalledWith('/api/mail-unsubscription', expect.objectContaining({ body: JSON.stringify({ token: 'abc.def' }) }));
});

test('refuse un lien incorrect', async () => {
  renderApp('/desinscription?token=faux', { 'GET /api/mail-unsubscription?token=faux': { status: 422, body: { error: 'desinscription_lien_invalide' } } });

  expect(await screen.findByRole('alert')).toHaveTextContent('desinscription_lien_invalide');
});
