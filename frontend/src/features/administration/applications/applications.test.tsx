import { screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';

import { alice, renderApp, session } from '../../../shared/test/renderApp';

const PAGE = '/api/admin/settings/admin_application_interne';

test('l’API et les tâches planifiées se règlent sans montrer les mots de passe', async () => {
  const { fetchMock } = renderApp('/admin/admin.php?p=admin_application_interne', {
    'GET /api/me': { body: session({ user: alice }) },
    'GET /api/admin/menu': { body: { pages: ['admin_application_interne'], pendingAccountRequests: 0, version: '5' } },
    [`GET ${PAGE}`]: {
      body: {
        values: { api_actif: true, api_token_duree: 30, verif_reservation_auto: false, motdepasse_verif_auto_grr: null, motdepasse_backup: null },
        context: { apiUrl: 'https://grr.example/api/v1/', activeTokens: 3, hasTasksPassword: false, hasBackupPassword: true },
      },
    },
    [`PUT ${PAGE}`]: { body: { notices: [] } },
    'DELETE /api/admin/api-tokens': { status: 204, body: null },
  });

  expect(await screen.findByText('https://grr.example/api/v1/')).toBeInTheDocument();
  expect(screen.queryByLabelText('verif_reservation_auto2')).not.toBeInTheDocument();
  await userEvent.click(screen.getByLabelText('verif_reservation_auto1'));
  await userEvent.type(screen.getByLabelText('verif_reservation_auto2'), 'secret');
  await userEvent.click(screen.getByLabelText('admin_pwd_enregistre_supprimer'));
  await userEvent.click(screen.getByLabelText('api_admin_revoquer'));
  await userEvent.click(screen.getByRole('button', { name: 'save' }));

  await waitFor(() => expect(fetchMock.mock.calls.some(([url, init]) => url === '/api/admin/api-tokens' && init?.method === 'DELETE')).toBe(true));
  const sent = fetchMock.mock.calls.find(([, init]) => init?.method === 'PUT')?.[1]?.body;
  expect(JSON.parse(sent as string)).toMatchObject({ verif_reservation_auto: true, motdepasse_verif_auto_grr: 'secret', motdepasse_backup: '' });
});
