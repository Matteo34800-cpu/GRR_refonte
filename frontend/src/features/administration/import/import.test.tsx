import { screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';

import { alice, renderApp, session } from '../../../shared/test/renderApp';

const field = (name: string, isRequired = false) => ({ name, isRequired, isUnique: isRequired, isMultiple: false });
const groups = { type: 'groupes', format: 'grr_standard', needsPeriod: false, fields: [field('gr_nom', true), field('gr_description')], columns: ['gr_nom', 'gr_description'] };
const users = { type: 'utilisateurs', format: 'grr_standard', needsPeriod: false, fields: [field('user_identifiant', true)], columns: ['user_identifiant'] };
const timetable = { type: 'reservations', format: 'undeuxtemps', needsPeriod: true, fields: [field('udt_jour', true)], columns: ['udt_jour'] };

test('un fichier est lu, contrôlé puis importé', async () => {
  const { fetchMock } = renderApp('/admin/admin.php?p=admin_import', {
    'GET /api/me': { body: session({ user: alice }) },
    'GET /api/admin/menu': { body: { pages: ['admin_import'], pendingAccountRequests: 0, version: '5' } },
    'GET /api/admin/import': { body: { formats: [users, groups, timetable], lastDay: '2027-07-01' } },
    'POST /api/admin/import/file': { body: { columnCount: 3, rows: [['Nom', 'Description', '?'], ['Profs', 'Tous', 'x'], ['', 'Rien', 'y']] } },
    'POST /api/admin/import/check': {
      body: { rows: [{ values: { gr_nom: 'Profs' }, exists: true, errors: {} }, { values: { gr_nom: '' }, exists: false, errors: { gr_nom: { error: 'admin_import_err_obligatoire', params: {} } } }] },
    },
    'POST /api/admin/import': { body: { imported: 0, ignored: 1, timetable: null, failures: [{ line: 0, weekday: null, label: '', error: 'refus', params: {} }] } },
  });

  await userEvent.selectOptions(await screen.findByLabelText('admin_import_quoi'), 'admin_import_type_reservations');
  expect(screen.getByLabelText(/admin_import_date_fin/)).toHaveValue('2027-07-01');
  await userEvent.selectOptions(screen.getByLabelText('admin_import_quoi'), 'admin_import_type_groupes');
  expect(screen.queryByLabelText(/admin_import_date_fin/)).not.toBeInTheDocument();
  await userEvent.click(screen.getByLabelText('admin_import_ignorer_premiere_ligne'));
  await userEvent.click(screen.getByRole('button', { name: 'submit' }));
  expect(await screen.findByText('admin_import_users_csv11')).toBeInTheDocument();
  await userEvent.upload(screen.getByLabelText('select_fichier'), new File(['x'], 'groupes.csv'));
  await userEvent.click(screen.getByRole('button', { name: 'submit' }));

  const selects = await screen.findAllByRole('combobox');
  // Le champ obligatoire a changé de colonne, puis disparaît
  await userEvent.selectOptions(selects[2] as HTMLElement, 'admin_import_champ_gr_nom');
  expect(within(selects[0] as HTMLElement).getByRole<HTMLOptionElement>('option', { name: 'admin_import_ignorer_colonne' }).selected).toBe(true);
  await userEvent.selectOptions(selects[2] as HTMLElement, 'admin_import_ignorer_colonne');
  await userEvent.click(screen.getByRole('button', { name: 'admin_import_continuer' }));
  expect(await screen.findByText('admin_import_note_obligatoire : admin_import_champ_gr_nom')).toBeInTheDocument();
  await userEvent.selectOptions(selects[0] as HTMLElement, 'admin_import_champ_gr_nom');
  await userEvent.click(screen.getByRole('button', { name: 'admin_import_continuer' }));

  expect(await screen.findByTitle('admin_import_err_obligatoire')).toHaveClass('table-danger');
  expect(screen.getByRole('cell', { name: 'admin_import_modification' })).toHaveClass('table-warning');
  await userEvent.click(screen.getByRole('button', { name: /admin_import_importer_valides/ }));
  expect(await screen.findByText(/admin_import_ligne_n.*refus/)).toBeInTheDocument();
  const sent = fetchMock.mock.calls.find(([url, init]) => url === '/api/admin/import' && init?.method === 'POST')?.[1]?.body;
  expect(JSON.parse(sent as string)).toMatchObject({ type: 'groupes', columns: ['gr_nom', 'gr_description', ''], rows: [['Profs', 'Tous', 'x'], ['', 'Rien', 'y']] });
});
