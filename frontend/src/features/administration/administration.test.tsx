import { screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';

import { alice, renderApp, session, type FakeApi } from '../../shared/test/renderApp';

const menu = { pages: ['admin_accueil', 'admin_room', 'admin_user', 'admin_user_demandes'], pendingAccountRequests: 3, version: '5.0.0a' };
const dashboard = { widgets: [{ id: 'raccourcis', width: 12 }, { id: 'atraiter', width: 6 }], hidden: [{ id: 'activite', width: 6 }], canSetDefault: true };

const renderAdmin = (path = '/admin/admin.php', responses: FakeApi = {}) =>
  renderApp(path, {
    'GET /api/me': { body: session({ user: alice }) },
    'GET /api/admin/menu': { body: menu },
    'GET /api/admin/dashboard': { body: dashboard },
    'GET /api/admin/dashboard/widgets/atraiter': { body: { moderations: 2, bookingRequests: 0, accountRequests: null } },
    'GET /api/admin/dashboard/widgets/activite': { body: [{ date: '2026-12-28', count: 1 }, { date: '2026-12-29', count: 4 }] },
    ...responses,
  });

test('le menu ne montre que les pages permises et leurs compteurs', async () => {
  renderAdmin();

  const users = await screen.findByRole('button', { name: /^admin_menu_user ?3$/ });
  expect(users).toHaveAttribute('aria-expanded', 'false');
  await userEvent.click(users);

  expect(users).toHaveAttribute('aria-expanded', 'true');
  expect(screen.getByRole('link', { name: /^admin_user_demandes ?3$/ })).toHaveAttribute('href', '/admin/admin.php?p=admin_user_demandes');
  expect(screen.queryByRole('button', { name: 'admin_menu_systeme' })).toBeNull();
});

test('la recherche mène à une page', async () => {
  renderAdmin();

  await userEvent.type(await screen.findByRole('searchbox'), 'structure ROOM{Enter}');

  expect(await screen.findByRole('heading', { level: 1, name: 'admin_room' })).toBeVisible();
});

test('refuse une page non permise', async () => {
  renderAdmin('/admin/admin.php?p=admin_type');

  expect(await screen.findByText('norights')).toBeVisible();
});

test('le tableau de bord se réarrange', async () => {
  const { fetchMock } = renderAdmin(undefined, { 'PUT /api/admin/dashboard': { body: null } });
  const toDo = await screen.findByRole('region', { name: 'a_traiter' });
  expect(await within(toDo).findByRole('link', { name: /^admin_accueil_a_moderer ?2$/ })).toBeVisible();

  await userEvent.click(screen.getByRole('button', { name: 'tdb_personnaliser' }));
  await userEvent.selectOptions(within(toDo).getByRole('combobox'), '1/4');
  await userEvent.click(within(screen.getByRole('region', { name: 'tdb_w_raccourcis' })).getByRole('button', { name: 'tdb_masquer' }));
  await userEvent.click(screen.getByRole('button', { name: 'tdb_ajouter_widget' }));
  await userEvent.click(screen.getByRole('button', { name: 'tdb_w_activite' }));
  await userEvent.click(screen.getByRole('button', { name: 'save' }));

  await waitFor(() => {
    const sent = fetchMock.mock.calls.find(([, init]) => init?.method === 'PUT')?.[1]?.body;
    expect(JSON.parse(String(sent))).toEqual({ widgets: [{ id: 'atraiter', width: 3 }, { id: 'activite', width: 6 }] });
  });
});
