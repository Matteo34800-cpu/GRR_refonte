import { screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';

import { alice, renderApp, session } from '../../../shared/test/renderApp';
import type { PendingBooking } from './api';

const pending: PendingBooking = {
  id: 7, place: 'Bâtiment A', room: 'Salle Vénus', usesPeriods: false, start: { date: '2026-12-29', time: '09:00' }, creator: 'BOB', beneficiary: 'ZOE',
};

afterEach(() => vi.restoreAllMocks());

test('le bandeau mène aux réservations à modérer, que l’on accepte par lot', async () => {
  const alert = vi.spyOn(window, 'alert').mockReturnValue();
  vi.spyOn(window, 'confirm').mockReturnValue(true);
  const { fetchMock } = renderApp('/moderationsliste', {
    'GET /api/me': { body: session({ user: alice, pendingModerations: 2 }) },
    'GET /api/moderation': { body: { showsSites: false, bookings: [pending, { ...pending, id: 8, room: 'Salle Mars' }] } },
    'POST /api/moderation': { body: { moderated: 2 } },
  });

  expect(await screen.findByRole('link', { name: '2resasToModerate' })).toHaveAttribute('href', '/moderationsliste');
  await userEvent.click(await screen.findByRole('button', { name: 'Accepter sélection' }));
  expect(alert).toHaveBeenCalled();
  await userEvent.click(screen.getByTitle('Sélectionner tout'));
  await userEvent.click(screen.getByRole('button', { name: 'Accepter sélection' }));

  expect(await screen.findByRole('status')).toHaveTextContent('2 modération(s) acceptée(s)');
  const call = fetchMock.mock.calls.find(([, options]) => options?.method === 'POST');
  expect(JSON.parse(call?.[1]?.body as string)).toEqual({ bookingIds: [7, 8], isAccepted: true });
});

test('refuse l’accès à ceux qui ne modèrent rien', async () => {
  renderApp('/moderationsliste', { 'GET /api/me': { body: session({ user: alice }) }, 'GET /api/moderation': { status: 403, body: { error: 'norights' } } });

  await waitFor(() => expect(screen.getByRole('alert')).toHaveTextContent('Accès réservé'));
  expect(screen.queryByText(/resaToModerate/)).toBeNull();
});
