import { screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';

import { alice, renderApp, session, type FakeApi } from '../../shared/test/renderApp';

const bonjour = { id: 'bonjour', name: 'Bonjour', summary: 'Salue', version: '1.0', author: '', licence: '', isInstalled: true, isActive: true, hasSettings: true };
const SETTINGS = '/api/admin/modules/bonjour/settings';

const renderAdmin = (page: string, responses: FakeApi) =>
  renderApp(`/admin/admin.php?p=${page}`, {
    'GET /api/me': { body: session({ user: alice }) },
    'GET /api/admin/menu': { body: { pages: ['admin_module'], pendingAccountRequests: 0, version: '' } },
    ...responses,
  });

test('un module complète la page de connexion', async () => {
  renderApp('/login', { 'GET /api/module-content': { body: { 'login-page': ['<b>Avec ma carte</b>'] } } });
  expect(await screen.findByText('Avec ma carte')).toBeInTheDocument();
});

test('installer, activer et configurer un module', async () => {
  const { fetchMock } = renderAdmin('admin_module', {
    'GET /api/admin/modules': { body: [{ ...bonjour, id: 'neuf', name: 'Neuf', isInstalled: false, isActive: false }, bonjour] },
    'PUT /api/admin/modules/neuf': { status: 204, body: null },
    'PUT /api/admin/modules/bonjour': { status: 204, body: null },
  });
  await userEvent.click(await screen.findByRole('button', { name: 'Installer' }));
  await waitFor(() => expect(fetchMock).toHaveBeenCalledWith('/api/admin/modules/neuf', expect.objectContaining({ body: '{"isActive":false}' })));
  await waitFor(() => expect(screen.getByRole('checkbox', { name: 'Bonjour' })).toBeEnabled());
  await userEvent.click(screen.getByRole('checkbox', { name: 'Bonjour' }));
  await waitFor(() => expect(fetchMock).toHaveBeenCalledWith('/api/admin/modules/bonjour', expect.objectContaining({ body: '{"isActive":false}' })));
  expect(screen.getAllByRole('link', { name: 'admin_configurer' })).toHaveLength(1);
});

test('un secret laissé vide est gardé', async () => {
  const { fetchMock } = renderAdmin('admin_module_config&m=bonjour', {
    [`GET ${SETTINGS}`]: {
      body: {
        name: 'Bonjour',
        fields: [
          { name: 'text', kind: 'text', label: 'Texte', help: '', value: 'Salut', hasStored: false },
          { name: 'key', kind: 'secret', label: 'Clé', help: '', value: null, hasStored: true },
          { name: 'loud', kind: 'toggle', label: 'Fort', help: '', value: '0', hasStored: false },
        ],
      },
    },
    [`PUT ${SETTINGS}`]: { status: 204, body: null },
  });
  await userEvent.click(await screen.findByLabelText('Fort'));
  await userEvent.click(screen.getByRole('button', { name: /save/ }));
  await waitFor(() => expect(fetchMock).toHaveBeenCalledWith(SETTINGS, expect.objectContaining({ body: '{"text":"Salut","key":null,"loud":"1"}' })));
});
