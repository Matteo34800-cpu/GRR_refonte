import { screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';

import { alice, renderApp, session } from '../../shared/test/renderApp';
import type { PendingRequest, RequestFormData } from './api';

const form: RequestFormData = {
  introductionHtml: '<p>Bonjour</p>', needsCaptcha: true, today: '2026-12-29', firstDay: '2026-01-01', lastDay: '2030-01-01', requester: null,
  areas: [{ id: 1, name: 'Bâtiment A', slotMinutes: 30, rooms: [{ id: 4, name: 'Salle Vénus' }, { id: 5, name: 'Salle Mars' }] }],
};
const pending: PendingRequest = {
  id: 9, requester: { name: 'Zoé Martin', email: 'zoe@example.test', phone: '' }, subject: 'Réunion', area: 'Bâtiment A', room: 'Salle Vénus',
  start: { date: '2026-12-30', time: '10:00' }, end: { date: '2026-12-30', time: '11:30' }, received: { date: '2026-12-29', time: '09:00' }, isPlaceTaken: false,
};

const sentTo = (fetchMock: ReturnType<typeof renderApp>['fetchMock'], url: string) =>
  fetchMock.mock.calls.filter(([address, options]) => address === url && options?.method === 'POST').map(([, options]) => JSON.parse(options?.body as string) as unknown);

afterEach(() => vi.restoreAllMocks());

test('envoie une demande une fois tout rempli', async () => {
  const { fetchMock } = renderApp('/contactresa', {
    'GET /api/booking-request-form': { body: form },
    'POST /api/booking-request-form': { body: {} },
  });

  await userEvent.click(await screen.findByRole('button', { name: 'Envoyer la demande de réservation' }));
  expect(screen.getAllByRole('alert').map((alert) => alert.textContent)).toEqual([
    'Votre nom est obligatoire', 'Votre prénom est obligatoire', 'Ce champ est obligatoire.', 'Le sujet de votre demande est obligatoire',
    'Choisissez un domaine', 'Choisissez une ressource', 'Ce champ est obligatoire.',
  ]);

  await userEvent.type(screen.getByLabelText('Votre nom'), 'Martin');
  await userEvent.type(screen.getByLabelText('Votre prénom'), 'Zoé');
  await userEvent.type(screen.getByLabelText('Votre adresse de courriel'), 'zoe@example.test');
  await userEvent.type(screen.getByLabelText('Sujet :'), 'Réunion');
  await userEvent.selectOptions(screen.getByLabelText('Domaines :'), 'Bâtiment A');
  await userEvent.selectOptions(screen.getByLabelText('Ressources :'), 'Salle Mars');
  await userEvent.selectOptions(screen.getByLabelText('Heure début :'), '10h');
  await userEvent.selectOptions(screen.getByLabelText('et'), '30 min');
  await userEvent.type(screen.getByLabelText('Captcha', { selector: 'input' }), 'abcde');
  await userEvent.click(screen.getByRole('button', { name: 'Envoyer la demande de réservation' }));

  expect(await screen.findByRole('status')).toHaveTextContent('demande_resa_enregistree');
  expect(sentTo(fetchMock, '/api/booking-request-form')).toEqual([
    {
      lastName: 'Martin', firstName: 'Zoé', email: 'zoe@example.test', phone: '', subject: 'Réunion', roomId: 5,
      date: '2026-12-29', hour: 10, minute: 0, durationMinutes: 90, captcha: 'abcde', locale: 'fr-fr',
    },
  ]);
  expect(screen.getByLabelText('Votre nom')).toHaveValue('');
});

test('le gestionnaire accepte ou refuse une demande', async () => {
  vi.spyOn(window, 'confirm').mockReturnValue(true);
  const { fetchMock } = renderApp('/moderationsliste', {
    'GET /api/me': { body: session({ user: alice, pendingModerations: 2, pendingRequests: 2 }) },
    'GET /api/moderation': { body: { showsSites: false, bookings: [] } },
    'GET /api/booking-requests': { body: { requests: [pending, { ...pending, id: 10, isPlaceTaken: true }] } },
    'POST /api/booking-requests/9': { body: {} },
    'POST /api/booking-requests/10': { body: {} },
  });

  expect(await screen.findByRole('button', { name: /^a_traiter\s*4/ })).toBeVisible();
  const [free, taken] = (await screen.findAllByRole('row')).slice(1).map((row) => within(row));
  expect(taken!.getByRole('button', { name: 'demande_resa_valider' })).toBeDisabled();
  await userEvent.click(taken!.getByRole('button', { name: 'demande_resa_refuser' }));
  await userEvent.type(taken!.getByLabelText('demande_resa_motif'), 'Travaux');
  await userEvent.click(taken!.getByRole('button', { name: 'demande_resa_confirmer_refus_bouton' }));
  await waitFor(() => expect(screen.getByRole('status')).toHaveTextContent('demande_resa_refusee'));
  await userEvent.click(free!.getByRole('button', { name: 'demande_resa_valider' }));
  await waitFor(() => expect(screen.getByRole('status')).toHaveTextContent('demande_resa_validee'));

  expect(sentTo(fetchMock, '/api/booking-requests/10')).toEqual([{ isAccepted: false, reason: 'Travaux' }]);
  expect(sentTo(fetchMock, '/api/booking-requests/9')).toEqual([{ isAccepted: true }]);
});
