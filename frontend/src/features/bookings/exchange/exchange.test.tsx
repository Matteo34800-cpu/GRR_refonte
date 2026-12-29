import { screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';

import { alice, renderApp, session } from '../../../shared/test/renderApp';
import type { ExchangeableBooking } from './api';

const booking: ExchangeableBooking = {
  id: 7, title: 'Cours', description: '', beneficiary: 'ALICE', type: 'Cours', color: 'A', usesPeriods: false, room: 'Salle Vénus',
  start: { date: '2026-12-29', time: '09:00' }, end: { date: '2026-12-29', time: '10:00' },
};
const other = { ...booking, id: 8, title: 'Conseil', room: 'Salle Mars' };
const me = { 'GET /api/me': { body: session({ user: alice }) } };

test('choisit une réservation, montre le résultat puis échange', async () => {
  const alert = vi.spyOn(window, 'alert').mockReturnValue();
  const { fetchMock } = renderApp('/echangeresa?id=7', {
    ...me,
    'GET /api/bookings/7/exchanges': { body: { booking, others: [other], colors: {} } },
    'GET /api/bookings/7/exchanges/8': {
      body: { booking: { ...booking, after: { ...other, start: { date: '2026-12-30', time: '14:00' } } }, other: { ...other, after: booking }, colors: {} },
    },
    'POST /api/bookings/7/exchanges/8': { body: {} },
  });

  await userEvent.click(await screen.findByRole('radio', { name: 'Conseil (8)' }));
  await userEvent.click(screen.getByRole('button', { name: 'OK' }));

  expect(await screen.findByText('mercredi 30 décembre 2026 - 14:00')).toBeVisible();
  await userEvent.click(screen.getByRole('button', { name: 'OK' }));
  expect(alert).toHaveBeenCalled();
  expect(fetchMock).toHaveBeenCalledWith('/api/bookings/7/exchanges/8', expect.objectContaining({ method: 'POST' }));
});

test('explique pourquoi la réservation ne peut pas être échangée', async () => {
  renderApp('/echangeresa?id=7', { ...me, 'GET /api/bookings/7/exchanges': { status: 422, body: { error: 'swap_entry_passe' } } });

  expect(await screen.findByRole('alert')).toHaveTextContent('swap_entry_passe');
  expect(screen.getByRole('button', { name: 'back' })).toBeVisible();
});
