import { screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';

import { alice, renderApp, session, type FakeApi } from '../../../shared/test/renderApp';

const PAGES = ['admin_config_ldap', 'admin_config_sso', 'admin_config_imap', 'admin_corresp_statut', 'admin_purge_accounts'];
const renderAdmin = (page: string, responses: FakeApi) =>
  renderApp(`/admin/admin.php?p=${page}`, {
    'GET /api/me': { body: session({ user: alice }) },
    'GET /api/admin/menu': { body: { pages: PAGES, pendingAccountRequests: 0, version: '' } },
    ...responses,
  });

const bodyOf = (fetchMock: ReturnType<typeof renderApp>['fetchMock'], url: string, method: string) =>
  JSON.parse(String(fetchMock.mock.calls.findLast(([called, init]) => called === url && init?.method === method)?.[1]?.body)) as unknown;

const ldapSettings = { ldap_statut: '', ConvertLdapUtf8toIso: false, ActiveModeDiagnostic: false, ldap_champ_recherche: 'uid', ldap_champ_nom: 'sn', ldap_champ_prenom: 'givenname', ldap_champ_email: 'mail', se3_liste_groupes_autorises: '' };
const ldap: FakeApi = {
  'GET /api/admin/settings/admin_config_ldap': { body: { values: ldapSettings, context: { isAvailable: true } } },
  'GET /api/admin/ldap': { body: { access: null, connectionProblem: null, pathProblem: null } },
};

test("l'annuaire se configure en trois étapes", async () => {
  const { fetchMock } = renderAdmin('admin_config_ldap', {
    ...ldap,
    'POST /api/admin/ldap/paths': { body: { paths: ['dc=lycee,dc=fr'] } },
    'PUT /api/admin/ldap': { body: { problems: ['admin_config_ldap_chemin_vide'] } },
  });
  await userEvent.click(await screen.findByRole('button', { name: 'configureLdap' }));
  await userEvent.type(screen.getByLabelText('login'), 'cn=grr');
  await userEvent.type(screen.getByLabelText('pwd'), 'abc');
  await userEvent.click(screen.getByRole('button', { name: 'next' }));
  expect(await screen.findByLabelText('dc=lycee,dc=fr')).toBeChecked();
  await userEvent.type(screen.getByRole('textbox', { name: 'admin_config_ldap_autre_chemin' }), 'ou=profs');
  await userEvent.click(screen.getByRole('button', { name: 'admin_config_ldap_enregistrer' }));
  expect(await screen.findByText('admin_config_ldap_chemin_vide')).toBeInTheDocument();
  expect(bodyOf(fetchMock, '/api/admin/ldap', 'PUT')).toMatchObject({ address: 'ldap://localhost', port: 389, login: 'cn=grr', password: 'abc', base: 'ou=profs', filter: '' });
});

test('un annuaire injoignable ramène à la saisie, sans la perdre', async () => {
  renderAdmin('admin_config_ldap', { ...ldap, 'POST /api/admin/ldap/paths': { status: 422, body: { error: 'admin_config_ldap_erreur_connexion', params: {} } } });
  await userEvent.click(await screen.findByRole('button', { name: 'configureLdap' }));
  await userEvent.type(screen.getByLabelText('login'), 'cn=grr');
  await userEvent.click(screen.getByRole('button', { name: 'next' }));
  expect(await screen.findByRole('alert')).toHaveTextContent('admin_config_ldap_erreur_connexion');
  await userEvent.click(screen.getByRole('button', { name: 'back' }));
  expect(screen.getByLabelText('login')).toHaveValue('cn=grr');
});

test('choisir un service de connexion unique montre ses réglages', async () => {
  const url = '/api/admin/settings/admin_config_sso';
  const { fetchMock } = renderAdmin('admin_config_sso', {
    [`GET ${url}`]: { body: { values: { sso_statut: '', cas_version: 'CAS_VERSION_2_0', sso_IsNotAllowedModify: 'n' }, context: {} } },
    [`PUT ${url}`]: { body: { notices: [] } },
  });
  await userEvent.selectOptions(await screen.findByLabelText('sso_environnement'), 'config_cas_title');
  await userEvent.click(screen.getByLabelText('statut_user'));
  await userEvent.click(screen.getByLabelText('sso_IsNotAllowedModify'));
  await userEvent.click(screen.getByRole('button', { name: 'save' }));
  await waitFor(() => expect(bodyOf(fetchMock, url, 'PUT')).toMatchObject({ sso_statut: 'cas_utilisateur', sso_IsNotAllowedModify: 'y' }));
});

test('le serveur de courrier se teste avec un compte', async () => {
  const { fetchMock } = renderAdmin('admin_config_imap', {
    'GET /api/admin/settings/admin_config_imap': { body: { values: { imap_statut: 'visiteur', imap_domaine: '', imap_adresse: 'mail.fr', imap_port: 993, imap_type: '/imap', imap_ssl: '/ssl', imap_cert: '', imap_tls: '' }, context: { canTest: true } } },
    'POST /api/admin/mailbox/test': { body: { isAccepted: false, server: 'mail.fr:993', error: 'Connection refused' } },
  });
  await userEvent.type(await screen.findByLabelText('login'), 'bob');
  await userEvent.type(screen.getByLabelText('pwd'), 'abc');
  await userEvent.click(screen.getByRole('button', { name: 'admin_config_imap_tester' }));
  expect(await screen.findByRole('alert')).toHaveTextContent('mail.fr:993');
  expect(bodyOf(fetchMock, '/api/admin/mailbox/test', 'POST')).toEqual({ login: 'bob', password: 'abc' });
});

test('une correspondance protégée se lit sans pouvoir la changer', async () => {
  const { fetchMock } = renderAdmin('admin_corresp_statut', {
    'GET /api/admin/status-mappings': {
      body: { statuses: ['visiteur', 'utilisateur'], mappings: [{ id: 1, code: 'DIR', label: 'Direction', status: 'administrateur' }, { id: 2, code: 'PROF', label: 'Professeur', status: 'visiteur' }] },
    },
    'PUT /api/admin/status-mappings/2': { status: 204, body: null },
  });
  await userEvent.selectOptions(await screen.findByRole('combobox', { name: 'statut_grr_modif PROF' }), 'statut_user');
  await userEvent.click(screen.getByRole('button', { name: 'statut_grr_modif' }));
  await waitFor(() => expect(bodyOf(fetchMock, '/api/admin/status-mappings/2', 'PUT')).toEqual({ status: 'utilisateur' }));
  expect(screen.getByRole('row', { name: /DIR/ })).toHaveTextContent('statut_administrator');
  expect(screen.getAllByRole('button', { name: 'delete' })).toHaveLength(1);
});

test('une purge demande confirmation puis donne son résultat', async () => {
  const { fetchMock } = renderAdmin('admin_purge_accounts', { 'POST /api/admin/account-purge': { body: { bookings: 3, links: 0, accounts: 2 } } });
  await userEvent.click(await screen.findByRole('button', { name: 'admin_purge_accounts_with_bookings' }));
  expect(fetchMock).not.toHaveBeenCalledWith('/api/admin/account-purge', expect.anything());
  await userEvent.click(screen.getByRole('button', { name: 'YES' }));
  expect(await screen.findByRole('status')).toHaveTextContent('tables_reservations');
  expect(bodyOf(fetchMock, '/api/admin/account-purge', 'POST')).toEqual({ action: 'bookings' });
});
