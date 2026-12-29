import { screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';

import { alice, renderApp, session, withConfig, type FakeApi } from '../../shared/test/renderApp';
import type { BookingDetails, Series } from './api';

const booking: BookingDetails = {
  id: 7,
  title: 'Cours [b]important[/b]',
  description: 'Voir [url=https://example.org]le site[/url]',
  area: { id: 1, name: 'Bâtiment A' },
  room: { id: 2, name: 'Salle Vénus' },
  usesPeriods: false,
  start: { date: '2026-12-29', time: '09:00' },
  end: { date: '2026-12-29', time: '10:30' },
  duration: [
    { unit: 'hours', count: 1 },
    { unit: 'minutes', count: 30 },
  ],
  type: 'Cours',
  beneficiary: { name: 'Zoé', isUnknown: false, contactUrl: 'mailto:zoe@example.org' },
  creator: { name: 'PARTI', isUnknown: true, contactUrl: null },
  isBorrowed: false,
  updated: { date: '2026-12-01', time: '08:00' },
  customFields: [{ name: 'Matériel', value: 'Micro' }],
  isKeyGiven: false,
  isMailReceived: false,
  confirmBefore: null,
  moderation: null,
  series: null,
  participants: null,
  attachments: [],
  lending: null,
  can: { change: true, copy: true, swap: false, delete: true, participate: false, registerOthers: false, attach: false, deleteAttachments: false, moderate: false, writeConfirmation: false, seeHistory: true },
};

const series: Series = {
  rule: 2,
  weeksInterval: 2,
  weekdays: [1, 3],
  cycleDay: null,
  start: { date: '2026-12-01', time: '09:00' },
  duration: [{ unit: 'hours', count: 1 }],
  lastDay: '2027-01-20',
  skipsPublicHolidays: true,
  skipsSchoolHolidays: false,
};

const PAGE = '/vuereservation?id=7&page=mois&year=2026&month=12&day=29';

function renderBooking(changes: Partial<BookingDetails> = {}, others: FakeApi = {}, path = PAGE) {
  return renderApp(path, {
    'GET /api/me': { body: session({ user: alice }) },
    'GET /api/bookings/7': { body: { ...booking, ...changes } },
    'DELETE /api/bookings/7?scope=single': { body: { deleted: 1 } },
    'DELETE /api/bookings/7?scope=following': { body: { deleted: 3 } },
    ...others,
  });
}

afterEach(() => vi.restoreAllMocks());

const cell = (label: RegExp) => screen.getByRole('rowheader', { name: label }).nextElementSibling;

test('montre la fiche et les textes mis en forme', async () => {
  renderBooking();

  expect((await screen.findByText('important')).tagName).toBe('STRONG');
  expect(screen.getByRole('link', { name: 'le site' })).toHaveAttribute('href', 'https://example.org');
  expect(cell(/^start_date/)).toHaveTextContent('mardi 29 décembre 2026 - 09:00');
  expect(cell(/^duration/)).toHaveTextContent('1 hours, 30 minutes');
  expect(cell(/^created_by/)).toHaveTextContent('utilisateur_inconnuPARTI)');
  expect(screen.getByRole('link', { name: 'Zoé' })).toHaveAttribute('href', 'mailto:zoe@example.org');
  expect(screen.getByRole('link', { name: 'editentry' })).toHaveAttribute('href', '/editentree?year=2026&month=12&day=29&id=7&page=mois');
  expect(screen.queryByText('swapentry')).toBeNull();
});

test('supprime après confirmation puis revient au planning', async () => {
  const confirm = vi.spyOn(window, 'confirm').mockReturnValueOnce(false).mockReturnValue(true);
  const { fetchMock } = renderBooking();
  const deletions = () => fetchMock.mock.calls.filter(([, options]) => options?.method === 'DELETE').length;

  await userEvent.click(await screen.findByRole('button', { name: 'deleteentry' }));
  expect(deletions()).toBe(0);
  await userEvent.click(screen.getByRole('button', { name: 'deleteentry' }));

  expect(confirm).toHaveBeenLastCalledWith('confirmdel\ndeleteentry');
  await waitFor(() => expect(fetchMock.mock.calls.map(([url]) => url)).toContain('/api/planning/month?room=2&date=2026-12-29'));
  expect(deletions()).toBe(1);
});

test('décrit la série et supprime les suivantes', async () => {
  vi.spyOn(window, 'confirm').mockReturnValue(true);
  const { fetchMock } = renderBooking({ series });

  const section = within(await screen.findByRole('group', { name: 'periodicite_associe' }));
  expect(section.getByText('week_1_of_2')).toBeVisible();
  expect(section.getByText('lundi, mercredi')).toBeVisible();
  expect(section.getByText('rep_hors_feries')).toBeVisible();
  await userEvent.click(section.getByRole('button', { name: 'deleteseriesposterieure' }));
  expect(fetchMock).toHaveBeenCalledWith('/api/bookings/7?scope=following', expect.objectContaining({ method: 'DELETE' }));
});

test('explique pourquoi la fiche est inaccessible', async () => {
  renderBooking({}, { 'GET /api/bookings/7': { status: 403, body: { error: 'norights' } } });

  expect(await screen.findByRole('alert')).toHaveTextContent('norights');
});

test('montre l’historique du plus ancien au plus récent', async () => {
  const entry = { login: '', detailsHtml: '', recipient: null, failed: false };
  renderBooking(
    {},
    {
      'GET /api/bookings/7/history': {
        body: {
          entries: [
            { ...entry, at: '2026-12-01 08:00:00', action: 'created', login: 'ALICE', detailsHtml: 'Création' },
            { ...entry, at: '2026-12-01 08:01:00', action: 'mailSent', recipient: 'beneficiary', failed: true },
          ],
        },
      },
    },
    '/resahistorique?idresa=7',
  );

  expect(await screen.findAllByText('01/12/2026')).toHaveLength(1);
  expect(screen.getByText('Création')).toBeVisible();
  expect(screen.getByRole('heading', { name: 'mail_desc_dest_beneficiaire error' })).toBeVisible();
});

test('la fiche s’ouvre en fenêtre depuis le planning', async () => {
  // jsdom ne sait pas ouvrir les <dialog>
  HTMLDialogElement.prototype.showModal = function showModal() {
    this.open = true;
  };
  const planned = {
    id: 7, color: 'A', isFull: false, canOpen: true, tooltip: null, isBorrowed: false, confirmBefore: null, awaitsModeration: false,
    isKeyGiven: false, isMailReceived: null, isParticipant: false, hasAttachment: false, firstSlot: 0, slotCount: 1,
    cell: { hours: null, beneficiary: null, creator: null, type: null, title: 'Cours', showsNumber: false, description: null, participants: null, customFields: [] },
  };
  const room = {
    id: 2, name: 'Salle Vénus', description: '', capacity: 0, isAvailable: true, isModerated: false, commentHtml: '', canOpenSheet: false,
    canConfigure: false, borrowedBooking: null, bookings: [planned], bookableSlots: [],
  };
  renderBooking({}, {
    ...withConfig({ bookingsOpenInPopup: true }),
    'GET /api/planning/navigation?area=1': {
      body: { listFormat: 'item', menuPosition: 'none', menuStartsHidden: false, calendarCount: 0, weekStart: 1, displayedDays: [], sites: [], areas: [], rooms: [], colors: {}, area: 1 },
    },
    'GET /api/planning/day?area=1': {
      body: {
        date: '2026-12-29', previousDay: '2026-12-28', nextDay: '2026-12-30', dayType: null, cycleDay: null, isClosed: false, room: null,
        area: { id: 1, name: 'Bâtiment A' }, usesPeriods: false, slots: [{ label: '9 h', hour: 9, minute: 0, period: null }], rooms: [room],
      },
    },
  }, '/jour?area=1');

  await userEvent.click(await screen.findByRole('link', { name: /Cours/ }));
  const dialog = within(await screen.findByRole('dialog', { name: 'entry' }));
  expect(await dialog.findByText('important')).toBeVisible();
  await userEvent.click(dialog.getByRole('button', { name: 'fermer' }));
  expect(screen.queryByRole('dialog')).toBeNull();
});

test('refuse toute la série depuis la fiche, avec un motif', async () => {
  const { fetchMock } = renderBooking(
    { series, moderation: { state: 'pending', moderator: null, reason: null }, can: { ...booking.can, moderate: true } },
    { 'POST /api/moderation': { body: { moderated: 3 } } },
  );

  await userEvent.click(await screen.findByLabelText('refuser_resa_serie'));
  await userEvent.type(screen.getByLabelText(/^justifier_decision_moderation/), 'Travaux');
  await userEvent.click(screen.getByRole('button', { name: 'save' }));

  const call = fetchMock.mock.calls.find(([, options]) => options?.method === 'POST');
  expect(JSON.parse(call?.[1]?.body as string)).toEqual({ bookingIds: [7], isAccepted: false, wholeSeries: true, reason: 'Travaux' });
  await waitFor(() => expect(screen.queryByText('moderate_entry')).toBeNull());
});

test('s’inscrit, puis inscrit d’autres personnes', async () => {
  vi.spyOn(window, 'confirm').mockReturnValue(true);
  const { fetchMock } = renderBooking(
    {
      participants: { max: 3, people: [{ name: 'Zoé', isUnknown: false, contactUrl: null }], includesViewer: false },
      can: { ...booking.can, participate: true, registerOthers: true },
    },
    {
      'PUT /api/bookings/7/participation': { body: {} },
      'GET /api/bookings/7/participants': { body: { people: [{ login: 'BOB', name: 'Martin Bob' }, { login: 'ZOE', name: 'Roy Zoé' }], registered: ['ZOE'] } },
      'PUT /api/bookings/7/participants': { body: {} },
    },
  );

  await userEvent.click(await screen.findByRole('button', { name: 'participant_validation' }));
  expect(fetchMock).toHaveBeenCalledWith('/api/bookings/7/participation', expect.objectContaining({ method: 'PUT' }));
  expect(screen.getByText('1/3')).toBeVisible();

  await userEvent.click(screen.getByRole('button', { name: 'participant_register_form' }));
  await userEvent.selectOptions(await screen.findByRole('listbox', { name: 'participant_register_form' }), 'BOB');
  await userEvent.click(screen.getByRole('button', { name: 'Ajouter' }));
  await userEvent.click(screen.getByRole('button', { name: 'save' }));

  const call = fetchMock.mock.calls.find(([url, options]) => url === '/api/bookings/7/participants' && options?.method === 'PUT');
  expect(JSON.parse(call?.[1]?.body as string)).toEqual({ logins: ['ZOE', 'BOB'] });
});

test('signale que la ressource est empruntée', async () => {
  const { fetchMock } = renderBooking(
    {
      lending: { state: null, current: { bookingId: 5, borrower: { name: 'Bob', isUnknown: false, contactUrl: null } }, canRemind: false, tracksKey: true, tracksMail: false },
    },
    { 'PUT /api/bookings/7/lending': { body: {} } },
  );

  expect(await screen.findByRole('link', { name: 'entryid5' })).toHaveAttribute('href', '/vuereservation?id=5');
  expect(screen.getByLabelText('signaler_reservation_en_cours_option_2')).toBeDisabled();
  await userEvent.click(screen.getByLabelText('signaler_reservation_en_cours_option_1'));
  await userEvent.click(screen.getByLabelText('msg_clef'));
  await userEvent.click(screen.getByRole('button', { name: 'save' }));

  const call = fetchMock.mock.calls.find(([, options]) => options?.method === 'PUT');
  expect(JSON.parse(call?.[1]?.body as string)).toEqual({ state: 'borrowed', isKeyGiven: true, isMailReceived: false, remindsNow: false });
});
