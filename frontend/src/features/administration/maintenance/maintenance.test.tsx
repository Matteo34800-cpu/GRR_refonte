import { fireEvent, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';

import { alice, renderApp, session, type FakeApi } from '../../../shared/test/renderApp';

const renderAdmin = (page: string, responses: FakeApi) =>
  renderApp(`/admin/admin.php?p=${page}`, {
    'GET /api/me': { body: session({ user: alice }) },
    'GET /api/admin/menu': { body: { pages: [page], pendingAccountRequests: 0, version: '5' } },
    ...responses,
  });
const database = { tables: [{ name: 'grr_entry', count: 12 }], groups: [{ id: 4, name: 'Stagiaires' }], canRestore: true };

const bodies = (path: string) =>
  vi.mocked(fetch).mock.calls.filter(([url]) => url === path).map(([, init]) => JSON.parse(init?.body as string) as unknown);

test('les données choisies ne sont effacées qu’après confirmation', async () => {
  renderAdmin('admin_nettoyage_bdd', {
    'GET /api/admin/maintenance': { body: database },
    'POST /api/admin/maintenance/cleaning': { status: 204, body: null },
    'POST /api/admin/maintenance/account-removal': { status: 204, body: null },
  });
  expect(await screen.findByRole('row', { name: 'grr_entry 12' })).toBeInTheDocument();

  const before = within(screen.getByRole('form', { name: 'supprimer_avant_date' }));
  await userEvent.type(before.getByLabelText('supprimer_avant_date'), '2026-01-31');
  await userEvent.click(before.getByRole('checkbox', { name: 'admin_nettoyage_resa' }));
  await userEvent.click(before.getByRole('button', { name: 'delete' }));
  expect(bodies('/api/admin/maintenance/cleaning')).toEqual([]);
  await userEvent.click(await screen.findByRole('button', { name: 'YES' }));
  await waitFor(() => expect(bodies('/api/admin/maintenance/cleaning')).toEqual([{ before: '2026-01-31', data: ['bookings'] }]));

  const all = within(screen.getByRole('form', { name: 'supprimer_tout' }));
  await userEvent.click(all.getByRole('checkbox', { name: 'admin_user - statut_visitor' }));
  await userEvent.click(all.getByRole('checkbox', { name: 'admin_user admin_groupe -' }));
  await userEvent.selectOptions(all.getByRole('combobox'), 'Stagiaires');
  await userEvent.click(all.getByRole('button', { name: 'delete' }));
  await userEvent.click(await screen.findByRole('button', { name: 'YES' }));
  await waitFor(() => expect(bodies('/api/admin/maintenance/account-removal')).toEqual([{ statuses: ['visiteur'], group: 4 }]));
});

test('une sauvegarde est vérifiée, confirmée puis restaurée', async () => {
  renderAdmin('admin_nettoyage_bdd', {
    'GET /api/admin/maintenance': { body: database },
    'POST /api/admin/restoration/check': { body: { database: 'grr_prod', information: ['Version GRR : 5'] } },
    'POST /api/admin/restoration': { body: { count: 40, errors: ['INSERT INTO grr_x'] } },
  });
  await userEvent.upload(await screen.findByLabelText('Restauration_de_la_base_GRR'), new File(['#'], 'base.sql'));
  // jsdom ne voit pas le fichier dans un champ obligatoire : le clic serait refusé
  fireEvent.submit(screen.getByRole('form', { name: 'explain_restore' }));

  expect(await screen.findByText('Version GRR : 5')).toBeInTheDocument();
  await userEvent.click(screen.getByRole('button', { name: 'Restaurer_la_sauvegarde' }));
  await userEvent.click(await screen.findByRole('button', { name: 'YES' }));
  expect(await screen.findByText('INSERT INTO grr_x')).toBeInTheDocument();
  expect(screen.getByRole('link', { name: 'msg_logout3' })).toHaveAttribute('href', '/login');
});

test('les informations du serveur sont réparties en onglets', async () => {
  renderAdmin('admin_infos', {
    'GET /api/admin/information': {
      body: {
        version: '5.1', databaseVersion: '5.1', isDatabaseUpToDate: true, tablePrefix: 'grr', latestVersion: null, searchesUpdates: false, server: null,
        time: { timestamp: 1, php: '01-01-2027 10:00', timezone: 'Europe/Paris', database: '2027-01-01 10:00:00' }, configuration: { TABLE_PREFIX: 'grr' },
      },
    },
  });
  expect(await screen.findByRole('textbox', { name: 'admin_infos_support' })).toHaveValue('num_version 5.1\nnum_versionbdd 5.1\n\nTime : 1\nTimezone : Europe/Paris');
  expect(screen.queryByRole('tab', { name: 'admin_infos_onglet_php' })).not.toBeInTheDocument();
  await userEvent.click(screen.getByRole('tab', { name: 'admin_infos_onglet_serveur' }));
  expect(screen.getByText('01-01-2027 10:00')).toBeInTheDocument();
});
