import { screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';

import { alice, renderApp, session, type FakeApi } from '../../../shared/test/renderApp';

const renderAdmin = (page: string, responses: FakeApi) =>
  renderApp(`/admin/admin.php?p=${page}`, {
    'GET /api/me': { body: session({ user: alice }) },
    'GET /api/admin/menu': { body: { pages: [page], pendingAccountRequests: 0, version: '5' } },
    ...responses,
  });

test('le journal des réservations mène à ce qui est arrivé à l’une d’elles', async () => {
  const booking = { id: 7, title: 'Réunion', start: '2027-01-05 08:00:00', end: '2027-01-05 09:00:00' };
  const entry = { login: 'BOB', detailsHtml: '<b>Titre</b> changé', recipient: null, failed: false, mailId: null };
  renderAdmin('admin_log_resa_liste', {
    'GET /api/admin/booking-log': { body: [{ ...booking, isDeleted: true }] },
    'GET /api/admin/booking-log/7': {
      body: {
        ...booking, description: '', creator: 'BOB', beneficiary: 'ALICE', areaName: 'Salles', roomName: 'Mercure', isKeyGiven: null, isMailReceived: false, borrowing: 'borrowed', maxParticipants: 0,
        entries: [
          { ...entry, at: '2027-01-04 10:00:00', action: 'changed' },
          { ...entry, at: '2027-01-04 10:00:01', action: 'mailSent', login: '', recipient: 'beneficiary', failed: true, mailId: 3 },
        ],
      },
    },
  });

  expect(await screen.findByRole('row', { name: /05-01-2027 08:00:00/ })).toBeInTheDocument();
  await userEvent.click(screen.getByRole('link', { name: 'admin_log_resa_detail 7' }));
  expect(await screen.findByText('Salles / Mercure')).toBeInTheDocument();
  expect(screen.getByText(/admin_log_resa_empruntee$/)).toBeInTheDocument();
  expect(screen.queryByText(/admin_log_resa_cle/)).not.toBeInTheDocument();
  expect(screen.getAllByText('04/01/2027')).toHaveLength(1);
  expect(screen.getByRole('link', { name: 'BOB' })).toHaveAttribute('href', '/admin/admin.php?p=admin_user_modify&user_login=BOB');
  expect(screen.getByRole('link', { name: 'mail_desc_dest_beneficiaire' })).toHaveAttribute('href', '/admin/admin.php?p=admin_view_emails&p_idlogmail=3');
});

test('un administrateur déconnecte quelqu’un, sauf les comptes externes', async () => {
  const person = (login: string, isLocal: boolean) => ({ login, name: `Nom ${login}`, email: `${login}@example.org`, isLocal });
  const { fetchMock } = renderAdmin('admin_view_connexions', {
    'GET /api/admin/connections': {
      body: {
        connected: [person('BOB', true), person('LDAP', false)],
        sessions: [{ login: 'BOB', name: 'Nom BOB', start: '2027-01-05 08:00:00', end: '2027-01-05 09:00:00', ip: null, userAgent: null, referer: null, state: 'open' }],
      },
    },
    'DELETE /api/admin/connections/BOB': { status: 204, body: null },
  });

  expect(await screen.findByRole('heading', { name: 'log05/01/2027' })).toBeInTheDocument();
  expect(screen.getAllByText('demo_info_cache')).toHaveLength(3);
  expect(within(screen.getByRole('row', { name: /LDAP/ })).queryByRole('button')).not.toBeInTheDocument();
  await userEvent.click(screen.getByRole('button', { name: 'disconnect2' }));
  await waitFor(() => expect(fetchMock).toHaveBeenCalledWith('/api/admin/connections/BOB', expect.objectContaining({ method: 'DELETE' })));
});
