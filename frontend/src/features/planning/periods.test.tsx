import { screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';

import { alice, renderApp, session, type FakeApi } from '../../shared/test/renderApp';
import type { BookingListPlanning, Hours, ListedBooking, Navigation, PlannedDay, PlannedRoom, RoomWeekPlanning } from './api';

const navigation: Navigation = {
  listFormat: 'item',
  menuPosition: 'left',
  menuStartsHidden: false,
  showsDateField: false,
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
  rooms: [{ id: 1, name: 'Mercure', description: '' }],
  colors: {},
  typeLegend: null,
  iconLegend: null,
};

const room: PlannedRoom = {
  id: 1,
  name: 'Mercure',
  description: '',
  capacity: 12,
  isAvailable: true,
  isModerated: false,
  commentHtml: '',
  canOpenSheet: false,
  canConfigure: false,
  borrowedBooking: null,
};

function booking(id: number, start: number, title: string, hours: Hours): ListedBooking {
  const content = { hours, beneficiary: null, creator: null, type: null, title, showsNumber: false, description: null, participants: null, customFields: [] };
  return {
    id,
    start,
    color: 'A',
    isFull: false,
    cell: content,
    tooltip: null,
    canOpen: true,
    isBorrowed: false,
    confirmBefore: null,
    awaitsModeration: false,
    isKeyGiven: false,
    isMailReceived: null,
    isParticipant: false,
    hasAttachment: false,
  };
}

const day = (date: string, changes: Partial<PlannedDay> = {}): PlannedDay => ({ date, dayType: null, cycleDay: null, isClosed: false, ...changes });

/** Lundi 1er et mardi 2 mars, puis lundi 8 : le reste du mois n'apporte rien aux tests. */
const list: BookingListPlanning = {
  date: '2027-03-02',
  firstDay: '2027-03-01',
  lastDay: '2027-03-31',
  previous: '2027-02-01',
  next: '2027-04-01',
  room: null,
  area: { id: 1, name: 'Bâtiment A' },
  usesPeriods: false,
  maxBookingsPerDay: 2,
  days: [day('2027-03-01', { cycleDay: '4' }), day('2027-03-02'), day('2027-03-08', { isClosed: true })],
  rooms: [
    {
      ...room,
      days: [
        { bookings: [booking(1, 20, 'Réunion', { start: '10:00', end: null, continuesAfter: true })], isBookable: true },
        { bookings: [booking(1, 20, 'Réunion', { start: null, end: null, continuesBefore: true, continuesAfter: true })], isBookable: false },
        { bookings: [], isBookable: false },
      ],
    },
    {
      ...room,
      id: 2,
      name: 'Vénus',
      days: [
        {
          bookings: [booking(2, 10, 'Atelier', { start: '08:00', end: '09:00' }), booking(3, 30, 'Conseil', { start: '14:00', end: '15:00' })],
          isBookable: true,
        },
        { bookings: [], isBookable: true },
        { bookings: [], isBookable: false },
      ],
    },
  ],
};

const roomWeek: RoomWeekPlanning = {
  ...list,
  room,
  slots: [8, 9].map((hour) => ({ label: `${hour} h`, hour, minute: 0, period: null })),
  days: [
    { ...day('2027-03-01'), bookings: [], bookableSlots: [1] },
    { ...day('2027-03-02', { isClosed: true }), bookings: [], bookableSlots: [] },
  ],
};

function render(path: string, api: FakeApi) {
  return renderApp(path, {
    'GET /api/me': { body: session({ user: alice }) },
    'GET /api/planning/navigation?area=1': { body: navigation },
    'GET /api/planning/navigation?room=1': { body: navigation },
    'GET /api/planning/month?area=1&scope=area': { body: list },
    'GET /api/planning/week?area=1': { body: list },
    'GET /api/planning/room-week?room=1': { body: roomWeek },
    ...api,
  });
}

const planning = async (name = /Bâtiment A/) => within(await screen.findByRole('table', { name }));

test('le mois d’un domaine range les jours par semaine et les réservations par heure', async () => {
  render('/mois_all?area=1', {});

  const rows = (await planning()).getAllByRole('row').filter((row) => row.querySelector('.monthday, .cell_month_o'));
  expect(rows).toHaveLength(2);
  const monday = rows[0]!.querySelector('td')!;
  expect(monday).toHaveTextContent('01 - rep_type_6 408:00to09:00VénusAtelier10:00to==>MercureRéunion...');
  expect(rows[0]).toHaveTextContent('<==all_day2==>');
  expect(within(rows[1]!).getByTitle('reservation_impossible')).toBeVisible();
});

test('le mois d’une ressource propose de réserver et y revient', async () => {
  render('/mois?room=1', { 'GET /api/planning/month?room=1': { body: { ...list, room: 1, rooms: [list.rooms[0]] } } });

  const links = (await planning(/Mercure/)).getAllByTitle('cliquez_pour_effectuer_une_reservation');
  expect(links.map((link) => link.getAttribute('href'))).toEqual(['/editentree?year=2027&month=03&day=01&room=1&page=mois&room_back=1']);
  expect(screen.getByTitle('see_month_for_this_room')).toBeVisible();
});

test('le mois en tableau abrège les réservations', async () => {
  render('/mois2_all?area=1', {});

  const table = await planning();
  const cells = within(table.getByRole('link', { name: 'Vénus' }).closest('tr')!).getAllByRole('cell');
  expect(cells[0]).toHaveTextContent('AtelCons');
  expect(table.getAllByText('R4')).toHaveLength(2);
});

test('la semaine d’un domaine a une ligne par ressource', async () => {
  render('/semaine_all?area=1', {});

  const row = (await planning()).getByRole('link', { name: 'Vénus' }).closest('tr')!;
  expect(row).toHaveTextContent('12 number_max2');
  expect(within(row).getAllByTitle('cliquez_pour_effectuer_une_reservation')).toHaveLength(2);
  expect(within(row).getAllByTitle('reservation_impossible')).toHaveLength(1);
});

test('la semaine d’une ressource garde la grille horaire', async () => {
  render('/semaine?room=1', {});

  const table = await planning();
  expect(table.getByRole('link', { name: 'lundi 01 mars' })).toHaveAttribute('href', '/jour?year=2027&month=03&day=01&room=1');
  expect(table.getByTitle('cliquez_pour_effectuer_une_reservation')).toHaveAttribute('href', expect.stringContaining('&day=01&room=1&page=semaine&room_back=1&hour=09'));
  expect(table.getAllByTitle('reservation_impossible')).toHaveLength(2);
});

test('sans ressource, la semaine montre tout le domaine', async () => {
  render('/semaine?area=1', {});

  expect((await planning()).getByRole('link', { name: 'Vénus' })).toBeVisible();
});

test('l’année enchaîne les mois choisis', async () => {
  const months = { from: '2027-02', to: '2027-03', years: [2026, 2028], site: null, areas: [list] };
  const { fetchMock } = render('/annee?area=1&from_month=2&from_year=2027&to_month=3&to_year=2027', {
    'GET /api/planning/months?area=1&from=2027-02&to=2027-03': { body: months },
    'GET /api/planning/months?area=1&from=2027-02&to=2028-03': { body: { ...months, to: '2028-03' } },
  });

  expect((await planning(/Mars 2027/)).getByRole('link', { name: 'Mars' })).toHaveAttribute('href', '/mois2_all?year=2027&month=03&day=01&area=1');
  expect(screen.getByRole('table', { name: /Février 2027/ })).toBeVisible();

  await userEvent.selectOptions(screen.getByLabelText('report_end : year'), '2028');
  await userEvent.click(screen.getByRole('button', { name: 'goto' }));
  expect(await screen.findByRole('table', { name: /Mars 2028/ })).toBeVisible();
  expect(fetchMock.mock.calls.map(([url]) => url)).toContain('/api/planning/months?area=1&from=2027-02&to=2028-03');
});
