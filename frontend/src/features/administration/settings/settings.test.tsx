import { screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';

import { alice, renderApp, session, type FakeApi } from '../../../shared/test/renderApp';

type FetchMock = ReturnType<typeof renderApp>['fetchMock'];

const renderAdmin = (page: string, responses: FakeApi) =>
  renderApp(`/admin/admin.php?p=${page}`, {
    'GET /api/me': { body: session({ user: alice }) },
    'GET /api/admin/menu': { body: { pages: ['admin_page_generale', 'admin_page_reservation', 'admin_page_connexion'], pendingAccountRequests: 0, version: '5' } },
    ...responses,
  });
const bodies = (fetchMock: FetchMock) => fetchMock.mock.calls.filter(([, init]) => init?.method === 'PUT').map(([, init]) => JSON.parse(String(init?.body)) as unknown);

test('les langues et le logo s’enregistrent avec les réglages généraux', async () => {
  const values = { authentification_obli: true, company: 'Lycée', grr_url: 'https://grr.test', langues_dispo: ['fr-fr'], default_css: 'default', default_language: 'fr-fr', fuseau_horaire: '', message_accueil: '', iframe_sites_autorises: '', webmaster_name: '', webmaster_email: '', technical_support_email: '' };
  const context = { locales: ['en-gb', 'fr-fr'], themes: [{ id: 'default', name: 'Defaut' }], timezones: ['Europe/Paris'], phpTimezone: 'UTC', now: '2026-12-29 14:47' };
  const { fetchMock } = renderAdmin('admin_page_generale', {
    'GET /api/admin/settings/admin_page_generale': { body: { values, context } },
    'PUT /api/admin/settings/admin_page_generale': { body: { notices: [{ level: 'info', text: 'à savoir', params: {} }] } },
    'POST /api/admin/images/logo': { body: null },
    'POST /api/admin/preferences/theme/sync': { body: null },
  });

  await userEvent.click(await screen.findByRole('button', { name: 'admin_generale_langues_dispo' }));
  await userEvent.click(screen.getByRole('checkbox', { name: 'langue_en-gb' }));
  await userEvent.upload(screen.getByLabelText('select_fichier'), new File(['x'], 'logo.png', { type: 'image/png' }));
  await userEvent.click(screen.getByRole('button', { name: 'save' }));

  expect(await screen.findByText('à savoir')).toBeVisible();
  expect(bodies(fetchMock)).toEqual([{ ...values, langues_dispo: ['fr-fr', 'en-gb'] }]);
  expect(fetchMock.mock.calls.some(([url]) => url === '/api/admin/images/logo')).toBe(true);

  await userEvent.click(screen.getByRole('button', { name: /du thème/ }));
  await userEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'YES' }));
  expect(await screen.findByText('admin_page_reservation_sync_terminee')).toBeVisible();
});

test('raccourcir la période demande de confirmer les réservations perdues', async () => {
  const values = { UserAllRoomsMaxBooking: -1, max_resa_affiche: 11, longueur_liste_ressources_max: 20, firstDay: '2027-01-01', lastDay: '2027-12-31', periodicite: true, mail_etat_destinataire: 0, legend: true, area_list_format: 'item', default_site: -1, default_area: -1, default_room: -1 };
  const { fetchMock } = renderAdmin('admin_page_reservation#p_periodicite', {
    'GET /api/admin/settings/admin_page_reservation': { body: { values, context: { bookingTypes: [], sites: null, areas: [] } } },
    'PUT /api/admin/settings/admin_page_reservation': { status: 409, body: { error: 'admin_confirm_change_date_bookings', details: { lostBookings: 12 } } },
  });

  const recurrence = await screen.findByRole('checkbox', { name: 'periodicite_msg' });
  await waitFor(() => expect(recurrence).toHaveFocus());
  await userEvent.click(recurrence);
  expect(screen.queryByRole('checkbox', { name: 'periodicite_option_feries' })).toBeNull();
  await userEvent.click(screen.getByRole('radio', { name: 'legend_msg : afficher_oui' }));
  await userEvent.click(screen.getByRole('button', { name: 'save' }));

  const dialog = await screen.findByRole('dialog');
  expect(within(dialog).getByText('12')).toBeVisible();
  await userEvent.click(within(dialog).getByRole('button', { name: 'YES' }));

  await waitFor(() => expect(bodies(fetchMock)).toHaveLength(2));
  expect(bodies(fetchMock)[1]).toEqual({ ...values, periodicite: false, legend: false, deletesOutsideBookings: true });
});
