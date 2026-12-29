import { fireEvent, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';

import { alice, renderApp, session, type FakeApi } from '../../../shared/test/renderApp';

const renderAdmin = (page: string, responses: FakeApi) =>
  renderApp(`/admin/admin.php?p=${page}`, {
    'GET /api/me': { body: session({ user: alice }) },
    'GET /api/admin/menu': { body: { pages: [page.split('&')[0]], pendingAccountRequests: 0, version: '5' } },
    ...responses,
  });
type FetchMock = ReturnType<typeof renderApp>['fetchMock'];
const sent = (fetchMock: FetchMock) =>
  fetchMock.mock.calls.filter(([, init]) => init?.method && init.method !== 'GET').map(([url, init]) => [init?.method, url, init?.body ? (JSON.parse(String(init.body)) as Record<string, unknown>) : null] as const);

const server = {
  values: {
    automatic_mail: true, grr_mail_method: 'smtp', mail_serveur_from: '', grr_mail_smtp: 'smtp.example.org', grr_mail_Username: 'grr', grr_mail_Password: null,
    grr_mail_from: '', grr_mail_fromname: '', smtp_secure: 'tls', smtp_port: 587, smtp_verify_peer: true, smtp_verify_depth: 3, smtp_allow_self_signed: false,
    smtp_verify_peer_name: true, grr_mail_Bcc: false, log_mail: true, log_mail_jours: 0,
  },
  context: { hasPassword: true, imposedSender: '', isServerFunctionDisabled: true, maxLogDays: 365 },
};

test('le mot de passe du serveur de mail n’est envoyé que s’il change, et le mail de test montre l’erreur', async () => {
  const { fetchMock } = renderAdmin('admin_mail_serveur', {
    'GET /api/admin/settings/admin_mail_serveur': { body: server },
    'PUT /api/admin/settings/admin_mail_serveur': { body: { notices: [] } },
    'POST /api/admin/test-mail': { body: { errors: ['Connexion refusée'] } },
  });
  const save = () => userEvent.click(screen.getByRole('button', { name: 'save' }));

  expect(await screen.findByRole('radio', { name: /^methode_mail.*methode_mail_desactive/ })).toBeDisabled();
  await userEvent.type(screen.getByLabelText('mail_test'), 'dsi@example.org');
  await save();
  expect(await screen.findByText(/Connexion refusée/)).toBeInTheDocument();
  await userEvent.type(screen.getByLabelText('pwd'), 'secret');
  await save();
  await waitFor(() => expect(sent(fetchMock)).toHaveLength(4));
  expect(screen.getByLabelText('pwd')).toHaveValue('');
  await userEvent.click(screen.getByRole('checkbox', { name: 'admin_pwd_enregistre_supprimer' }));
  await save();
  await waitFor(() => expect(sent(fetchMock)).toHaveLength(6));

  const calls = sent(fetchMock);
  expect(calls.filter(([method]) => method === 'PUT').map(([, , body]) => body?.grr_mail_Password)).toEqual([null, 'secret', '']);
  expect(calls[1]).toEqual(['POST', '/api/admin/test-mail', { address: 'dsi@example.org' }]);
});

test('seuls les modèles modifiés sont enregistrés, dans toutes les langues', async () => {
  const text = (subject: string, body = '<p>Bonjour</p>') => ({ subject, body, hasDefault: true, isInherited: false });
  const templates = { entete: text(''), pied: { ...text('', ''), hasDefault: false }, test: text('Essai') };
  const { fetchMock } = renderAdmin('admin_mails', {
    'GET /api/admin/mail-templates/fr-fr': { body: templates },
    'GET /api/admin/mail-templates/en-gb': { body: templates },
    'PUT /api/admin/mail-templates': { status: 204, body: null },
    'DELETE /api/admin/mail-templates/en-gb/test': { status: 204, body: null },
  });

  expect(await screen.findByText('mail_habillage_vide')).toBeInTheDocument();
  expect(screen.queryByRole('textbox', { name: /mail_sujet/ })).not.toBeInTheDocument();
  await userEvent.click(screen.getByRole('tab', { name: 'mail_type_adm_test' }));
  fireEvent.change(await screen.findByRole('textbox', { name: /mail_sujet/ }), { target: { value: 'Essai 2' } });
  await userEvent.click(screen.getByRole('tab', { name: /en-gb/ }));
  expect(await screen.findByRole('textbox', { name: /mail_sujet/ })).toHaveValue('Essai');
  await userEvent.click(screen.getByRole('button', { name: 'save' }));
  await waitFor(() => expect(sent(fetchMock)).toEqual([['PUT', '/api/admin/mail-templates', { templates: [{ locale: 'fr-fr', name: 'test', subject: 'Essai 2', body: '<p>Bonjour</p>' }] }]]));

  await userEvent.click(screen.getByRole('button', { name: 'mail_reinit' }));
  await userEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'YES' }));
  await waitFor(() => expect(sent(fetchMock).at(-1)?.slice(0, 2)).toEqual(['DELETE', '/api/admin/mail-templates/en-gb/test']));
});

test('des personnes suivent les réservations d’une ressource', async () => {
  const { fetchMock } = renderAdmin('admin_email_manager&p_room=10', {
    'GET /api/admin/mail-recipients': {
      body: { isServerEnabled: true, isAutomatic: false, alwaysConfirms: false, canChangeSettings: false, areas: [{ id: 1, name: 'Salles', rooms: [{ id: 10, name: 'Mercure', description: 'RDC' }] }] },
    },
    'GET /api/admin/mail-recipients/rooms/10': {
      body: { followers: [{ login: 'BOB', lastName: 'Durand', firstName: 'Bob', onEachBooking: true, weekly: false }], candidates: [{ login: 'ALICE', name: 'Martin Alice' }] },
    },
    'POST /api/admin/mail-recipients/rooms/10': { status: 204, body: null },
    'PUT /api/admin/mail-recipients/rooms/10/BOB': { status: 204, body: null },
    'DELETE /api/admin/mail-recipients/rooms/10/BOB': { status: 204, body: null },
  });

  expect(await screen.findByRole('combobox', { name: 'areas' })).toHaveDisplayValue('Salles');
  expect(screen.getByText('attention_mail_automatique_desactive')).toBeInTheDocument();
  expect(screen.queryByText('attention_mail_desactive')).not.toBeInTheDocument();
  expect(screen.queryByRole('button', { name: 'save' })).not.toBeInTheDocument();
  await userEvent.selectOptions(screen.getByRole('combobox', { name: 'add_user_to_list' }), 'ALICE');
  await userEvent.click(screen.getByRole('button', { name: 'add' }));
  await userEvent.click(screen.getByRole('checkbox', { name: 'admin_email_manager_mail_hebdo' }));
  await userEvent.click(screen.getByRole('button', { name: 'delete' }));
  await userEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'YES' }));
  await waitFor(() =>
    expect(sent(fetchMock)).toEqual([
      ['POST', '/api/admin/mail-recipients/rooms/10', { login: 'ALICE' }],
      ['PUT', '/api/admin/mail-recipients/rooms/10/BOB', { onEachBooking: true, weekly: true }],
      ['DELETE', '/api/admin/mail-recipients/rooms/10/BOB', null],
    ]),
  );
});

test('le journal ouvre un mail', async () => {
  const mail = { id: 7, date: '2027-01-05 08:00:00', from: 'grr@example.org', to: 'alice@example.org', subject: 'Confirmation', bookingId: 3, error: 'Refusé par le serveur' };
  renderAdmin('admin_view_emails', {
    'GET /api/admin/mail-log': { body: [{ ...mail, excerpt: 'Bonjour' }] },
    'GET /api/admin/mail-log/7': { body: { ...mail, html: '<p>Bonjour Alice</p>', template: 'mails_resa_1_2_fr-fr', recipient: 2 } },
  });

  expect(await screen.findByText('log_mail05-01-2027')).toBeInTheDocument();
  expect(screen.getByRole('row', { name: /Refusé p/ })).toHaveClass('table-danger');
  await userEvent.click(screen.getByRole('link', { name: 'mail_message : Confirmation' }));
  expect(await screen.findByText('Bonjour Alice')).toBeInTheDocument();
  expect(screen.getByText(/type: 2 \| idresa: 3/)).toBeInTheDocument();
});
