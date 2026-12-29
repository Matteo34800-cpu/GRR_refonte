import { screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';

import { alice, renderApp, session } from '../../shared/test/renderApp';
import type { RoomAccess, RoomSheet } from './api';

const area = { name: 'Bâtiment A', isRestricted: true };
const sheet: RoomSheet = {
  name: 'Salle Vénus',
  area,
  isAvailable: false,
  description: "À l'étage",
  commentHtml: '<p>Clé à l’accueil</p>',
  capacity: 12,
  maxBookings: null,
  maxAreaBookings: 4,
  maxDaysAhead: null,
  minMinutesAhead: 0,
  pictures: ['/api/rooms/2/pictures/a.jpg', '/api/rooms/2/pictures/b.jpg'],
};

test('la fiche montre les limites utiles et fait défiler les photos', async () => {
  renderApp('/ressourcefiche?id_room=2', { 'GET /api/me': { body: session({ user: alice }) }, 'GET /api/rooms/2/sheet': { body: sheet } });

  expect(await screen.findByText('Clé à l’accueil')).toBeVisible();
  expect(screen.getByText(/msg_max_booking_area/)).toHaveTextContent('4');
  expect(screen.queryByText(/delais_/)).toBeNull();

  const second = screen.getByRole('button', { name: 'Image_de_la_ressource 2' });
  expect(second).toHaveAttribute('aria-current', 'false');
  await userEvent.click(screen.getByRole('button', { name: 'previous' }));
  expect(second).toHaveAttribute('aria-current', 'true');
});

test('les droits sont rangés par sorte', async () => {
  const access: RoomAccess = {
    name: 'Salle Vénus',
    area,
    areaAdministrators: [],
    managers: [{ login: 'BOB', name: 'Martin Bob', isActive: false }],
    followers: [],
    areaMembers: [],
    bookers: [],
  };
  renderApp('/vuedroitsressource?id_room=2', { 'GET /api/me': { body: session({ user: alice }) }, 'GET /api/rooms/2/access': { body: access } });

  expect(await screen.findByText(/Martin Bob/)).toHaveTextContent('Martin Bob (BOB) - no_activ_user');
  expect(screen.queryByText('utilisateurs_administrateurs_domaine')).toBeNull();
  expect(screen.getByText('aucun_utilisateur_reservant')).toBeVisible();
});
