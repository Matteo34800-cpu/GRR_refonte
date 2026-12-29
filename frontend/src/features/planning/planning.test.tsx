import { fireEvent, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';

import { alice, renderApp, session, type FakeApi } from '../../shared/test/renderApp';
import type { BookingContent, DayPlanning, DayRoom, Navigation, PlannedBooking } from './api';

const navigation: Navigation = {
  listFormat: 'item',
  menuPosition: 'left',
  menuStartsHidden: false,
  showsDateField: true,
  calendarCount: 1,
  printOpensNewWindow: false,
  canMoveBookings: false,
  canSwapBookings: false,
  weekStart: 1,
  displayedDays: [1, 2, 3, 4, 5],
  site: null,
  sites: [],
  area: 1,
  areas: [{ id: 1, name: 'Bâtiment A' }],
  rooms: [
    { id: 1, name: 'Salle Mercure', description: 'Rez-de-chaussée' },
    { id: 2, name: 'Salle Vénus', description: '' },
  ],
  colors: { A: { background: '#1abc9c', text: '#000', icon: '#000' } },
  typeLegend: [{ name: 'Cours', color: 'A' }],
  iconLegend: ['key'],
};

const content: BookingContent = {
  hours: { start: '08:00', end: '10:00' },
  beneficiary: 'Alice Martin',
  creator: null,
  type: null,
  title: 'Cours <b>',
  showsNumber: false,
  description: null,
  participants: { count: 1, max: 5 },
  customFields: [{ name: 'Matériel', value: 'Micro' }],
};

const booking: PlannedBooking = {
  id: 7,
  color: 'A',
  isFull: false,
  cell: content,
  tooltip: { ...content, hours: null, beneficiary: null, title: null, showsNumber: true, participants: null, customFields: [] },
  canOpen: true,
  isBorrowed: false,
  confirmBefore: null,
  awaitsModeration: false,
  isKeyGiven: true,
  isMailReceived: null,
  isParticipant: false,
  hasAttachment: false,
};

const room: DayRoom = {
  id: 1,
  name: 'Salle Mercure',
  description: '',
  capacity: 0,
  isAvailable: true,
  isModerated: false,
  commentHtml: '',
  canOpenSheet: false,
  canConfigure: false,
  borrowedBooking: null,
  bookings: [{ ...booking, firstSlot: 0, slotCount: 2 }],
  bookableSlots: [2],
};

const day: DayPlanning = {
  date: '2026-12-29',
  previousDay: '2026-12-28',
  nextDay: '2026-12-30',
  dayType: null,
  cycleDay: '3',
  isClosed: false,
  area: { id: 1, name: 'Bâtiment A' },
  room: null,
  usesPeriods: false,
  slots: [8, 9, 10, 11].map((hour) => ({ label: `${hour} h`, hour, minute: 0, period: null })),
  rooms: [room],
};

function renderDay(changes: Partial<DayPlanning> = {}, menu: Partial<Navigation> = {}, path = '/jour?area=1', others: FakeApi = {}) {
  return renderApp(path, {
    'GET /api/me': { body: session({ user: alice }) },
    'GET /api/planning/navigation?area=1': { body: { ...navigation, ...menu } },
    'GET /api/planning/day?area=1': { body: { ...day, ...changes } },
    'GET /api/planning/day?area=1&date=2026-12-30': { body: { ...day, date: '2026-12-30', rooms: [] } },
    ...others,
  });
}

async function table() {
  return within(await screen.findByRole('table', { name: /Bâtiment A/ }));
}

test('une réservation occupe toutes ses lignes et ouvre sa fiche', async () => {
  renderDay();

  const cell = (await table()).getByText(/Cours <b>/).closest('td')!;
  expect(cell).toHaveAttribute('rowspan', '2');
  expect(cell).toHaveClass('typeA');
  expect(cell).toHaveTextContent('08:00to10:00Alice MartinCours <b>1/5Matérieldeux_pointsMicro');
  const link = within(cell).getByRole('link');
  expect(link).toHaveAttribute('title', 'entryid7');
  expect(link).toHaveAttribute('href', '/vuereservation?year=2026&month=12&day=29&id=7&page=jour');
});

test('n’ouvre pas la fiche d’une réservation interdite', async () => {
  renderDay({ rooms: [{ ...room, bookings: [{ ...booking, canOpen: false, firstSlot: 0, slotCount: 1 }] }] });

  expect(within((await table()).getByText(/Cours/).closest('td')!).queryByRole('link')).toBeNull();
});

test('propose de réserver seulement les créneaux permis', async () => {
  renderDay();

  const links = (await table()).getAllByTitle('cliquez_pour_effectuer_une_reservation');
  expect(links.map((link) => link.getAttribute('href'))).toEqual([
    '/editentree?year=2026&month=12&day=29&room=1&page=jour&room_back=0&hour=10&minute=00',
  ]);
});

test('un créneau intitulé est réservé par son numéro', async () => {
  renderDay({ usesPeriods: true, slots: [{ label: 'M1', hour: 12, minute: 0, period: 0 }], rooms: [{ ...room, bookings: [], bookableSlots: [0] }] });

  expect((await table()).getByTitle('cliquez_pour_effectuer_une_reservation')).toHaveAttribute('href', expect.stringMatching(/&period=0$/));
});

test('signale un jour fermé', async () => {
  renderDay({ isClosed: true, rooms: [{ ...room, bookings: [], bookableSlots: [] }] });

  expect((await table()).getAllByTitle('reservation_impossible')).toHaveLength(4);
});

test('passe au jour suivant', async () => {
  renderDay();

  await userEvent.click(await screen.findByRole('button', { name: 'dayafter' }));

  expect(await screen.findByText(/Mercredi 30 décembre 2026/)).toBeVisible();
});

test('le calendrier ne montre que les jours ouverts et marque le jour affiché', async () => {
  renderDay();

  const calendar = within((await screen.findByText('Lun.')).closest('table')!);
  expect(calendar.queryByText('Dim.')).toBeNull();
  expect(calendar.queryByRole('link', { name: '27' })).toBeNull();
  expect(calendar.getByRole('link', { name: '29', current: 'date' })).toHaveAttribute('href', '/jour?year=2026&month=12&day=29&area=1');
});

test.each(['item', 'select', 'list'] as const)('choisit une ressource dans la présentation « %s »', async (listFormat) => {
  renderDay({}, { listFormat });
  await table();

  if (listFormat === 'select') {
    expect(screen.getByRole('option', { name: 'Salle Mercure (Rez-de-chaussée)' })).toHaveValue('/jour?year=2026&month=12&day=29&room=1');
  } else if (listFormat === 'list') {
    expect(screen.getByRole('link', { name: 'Salle Vénus' })).toHaveAttribute('href', '/jour?year=2026&month=12&day=29&room=2');
  } else {
    expect(screen.getByRole('button', { name: 'all_rooms' })).toHaveClass('item_select');
  }
});

test('cache et montre le menu', async () => {
  renderDay();

  await userEvent.click(await screen.findByTitle('hide_left_menu'));
  expect(screen.queryByText('show_color_key')).toBeNull();
  await userEvent.click(screen.getByTitle('show_left_menu'));
  expect(screen.getByText('show_color_key')).toBeVisible();
});

test('la version à imprimer n’a ni bandeau, ni menu, ni lien de réservation', async () => {
  renderDay({}, {}, '/jour?area=1&pview=1&precedent=1');

  await table();
  expect(screen.queryByText('show_color_key')).toBeNull();
  expect(screen.queryByRole('button', { name: 'Alice Martin' })).toBeNull();
  expect(screen.queryByTitle('cliquez_pour_effectuer_une_reservation')).toBeNull();
  expect(screen.getByRole('button', { name: 'previous' })).toBeVisible();
});

test('explique pourquoi un planning est inaccessible', async () => {
  vi.spyOn(console, 'error').mockImplementation(() => undefined);
  renderDay({}, {}, '/jour?area=1&year=2035&month=1&day=2', {
    'GET /api/planning/day?area=1&date=2035-01-02': { status: 422, body: { error: 'nobookings', params: { from: '01/01/2027', to: '31/12/2027' } } },
  });

  expect(await screen.findByRole('alert')).toHaveTextContent('nobookings 02/01/2035begin_bookings01/01/2027end_bookings31/12/2027');
  expect(screen.getByRole('button', { name: 'all_rooms' })).toBeVisible();
});

test('l’accueil ouvre le planning par défaut', async () => {
  const { fetchMock } = renderDay({}, {}, '/', { 'GET /api/planning/home': { body: { view: 'jour', area: 1, room: null, site: null } } });

  await table();
  await waitFor(() => expect(fetchMock.mock.calls.map(([url]) => url)).toContain('/api/planning/day?area=1'));
});

const dataTransfer = { clearData: vi.fn(), setData: vi.fn(), setDragImage: vi.fn() };
const movable = { canMoveBookings: true, canSwapBookings: true };

test('déplace une réservation sur un créneau libre', async () => {
  const { fetchMock } = renderDay({}, movable, undefined, { 'PUT /api/bookings/7/place': { body: {} } });
  const dragged = (await table()).getByText(/Cours <b>/).closest('td')!;
  const target = (await table()).getByTitle('cliquez_pour_effectuer_une_reservation').closest('td')!;

  fireEvent.dragStart(dragged, { dataTransfer });
  fireEvent.dragOver(target);
  expect(target).toHaveClass('resa-deplacement-cible');
  fireEvent.drop(target);

  await waitFor(() => expect(fetchMock).toHaveBeenCalledWith('/api/bookings/7/place', expect.objectContaining({ body: JSON.stringify({ room: 1, date: '2026-12-29', time: '10:00' }) })));
});

test('dit pourquoi le déplacement est refusé', async () => {
  const alert = vi.spyOn(window, 'alert').mockReturnValue();
  renderDay({}, movable, undefined, { 'PUT /api/bookings/7/place': { status: 409, body: { error: 'reservation_impossible' } } });

  fireEvent.dragStart((await table()).getByText(/Cours <b>/).closest('td')!, { dataTransfer });
  fireEvent.drop((await table()).getByTitle('cliquez_pour_effectuer_une_reservation').closest('td')!);

  await waitFor(() => expect(alert).toHaveBeenCalledWith(expect.stringMatching(/^reservation_impossible 29 /)));
});

test('demande confirmation avant d’échanger deux réservations', async () => {
  HTMLDialogElement.prototype.showModal ??= function showModal() {
    this.open = true;
  };
  const place = { room: 'Salle', start: { date: '2026-12-29', time: '08:00' }, end: { date: '2026-12-29', time: '10:00' } };
  const swapped = { ...place, id: 7, title: 'Cours', description: '', beneficiary: 'ALICE', type: 'Cours', color: 'A', usesPeriods: false, after: place };
  const { fetchMock } = renderDay(
    { rooms: [{ ...room, bookings: [...room.bookings, { ...booking, id: 8, firstSlot: 3, slotCount: 1 }] }] },
    movable,
    undefined,
    { 'GET /api/bookings/7/exchanges/8': { body: { booking: swapped, other: { ...swapped, id: 8 }, colors: {} } }, 'POST /api/bookings/7/exchanges/8': { body: {} } },
  );
  const [first, second] = (await table()).getAllByText(/Cours <b>/).map((text) => text.closest('td')!);

  fireEvent.dragStart(first!, { dataTransfer });
  expect(second).toHaveClass('resa-echange-possible');
  fireEvent.drop(second!);
  await userEvent.click(await screen.findByRole('button', { name: 'OK' }));

  expect(fetchMock).toHaveBeenCalledWith('/api/bookings/7/exchanges/8', expect.objectContaining({ method: 'POST' }));
});

test('sans le réglage, les réservations ne se déplacent pas', async () => {
  renderDay();

  expect((await table()).getByText(/Cours <b>/).closest('td')).not.toHaveAttribute('draggable');
  expect(screen.queryByTitle('etirer_reservation')).toBeNull();
});
