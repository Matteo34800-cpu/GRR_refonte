import { screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';

import { alice, renderApp, session, type FakeApi } from '../../../shared/test/renderApp';
import type { AreaDetails, ResourceTree } from './api';

const tree: ResourceTree = {
  isMultisite: false,
  canToggleMultisite: false,
  sites: [],
  siteId: null,
  canAddArea: false,
  areas: [{ id: 1, name: 'Étage', isRestricted: false, canDelete: false, rooms: [{ id: 7, name: 'Salle Mars', description: '', capacity: 12, isAvailable: true, hasBookingList: false, isConfidential: false }] }],
};
const area: AreaDetails = {
  name: 'Étage', position: 0, isRestricted: false, weekStart: 1, displayedDays: [1, 2], usesPeriods: false, periods: [], openingHour: 8, closingHour: 19, closingMinutes: 0, slotSeconds: 1800,
  defaultDuration: 1800, usesTwentyFourHourFormat: true, titlePolicy: 1, descriptionPolicy: 0, acceptsAttachments: false, minimumLevelToSeeAttachments: 1, minimumLevelToAttach: 1, ipAddress: '',
  maxBookingsPerUser: -1, maxDuration: -1, maxSeriesDays: -1,
};

const renderAdmin = (page: string, responses: FakeApi) =>
  renderApp(`/admin/admin.php?p=${page}`, {
    'GET /api/me': { body: session({ user: alice }) },
    'GET /api/admin/menu': { body: { pages: ['admin_accueil', 'admin_room'], pendingAccountRequests: 0, version: '' } },
    'GET /api/admin/resources': { body: tree },
    ...responses,
  });

test('un domaine se replie et ne propose que ce qui est permis', async () => {
  renderAdmin('admin_room', {});
  const card = await screen.findByRole('region', { name: 'Étage' });
  expect(within(card).getByText('Salle Mars')).toBeVisible();
  expect(within(card).getAllByRole('button', { name: 'delete' })[0]).toBeDisabled();

  await userEvent.click(within(card).getByRole('button', { name: 'Étage' }));
  expect(within(card).queryByText('Salle Mars')).toBeNull();
});

test('changer le type de créneaux prévient que les réservations seront effacées', async () => {
  const { fetchMock } = renderAdmin('admin_edit_domaine&p_action=3&p_id_area=1', {
    'GET /api/admin/areas/1': { body: { details: area, siteId: null, sites: null } },
    'PUT /api/admin/areas/1': { body: null },
  });
  await userEvent.click(await screen.findByRole('radio', { name: 'creneaux_de_reservation_pre_definis' }));
  expect(screen.getByRole('alert')).toHaveTextContent('avertissement_change_type');

  const count = screen.getByRole('spinbutton', { name: 'nombre_de_creneaux' });
  await userEvent.clear(count);
  await userEvent.type(count, '2');
  await userEvent.type(screen.getByRole('textbox', { name: 'intitule_creneau1deux_points' }), 'Matin');
  await userEvent.click(screen.getByRole('button', { name: 'save' }));

  await waitFor(() => {
    const sent = fetchMock.mock.calls.find(([, init]) => init?.method === 'PUT')?.[1]?.body;
    expect(JSON.parse(String(sent))).toMatchObject({ usesPeriods: true, periods: ['Matin', ''], displayedDays: [1, 2] });
  });
});
