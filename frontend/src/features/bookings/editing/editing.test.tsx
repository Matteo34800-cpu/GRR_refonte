import { screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';

import { alice, renderApp, session, type FakeApi } from '../../../shared/test/renderApp';
import type { AreaOptions, BookingFormData, RoomOption } from './api';

const mercure: RoomOption = {
  id: 1, name: 'Mercure', description: '', isModerated: false, asksDuration: true, canChooseBeneficiary: true, canNotify: false,
  maxSeriesDays: null, confirmationDays: 0, asksKey: false, asksBorrowing: false, canAttach: true, defaultMaxParticipants: null,
};

const area: AreaOptions = {
  id: 1, name: 'Bâtiment A', weekStart: 1, periods: null, opening: '08:00', closing: '19:00', title: 'required', description: 'optional',
  durationUnits: ['minutes', 'hours'], types: [{ letter: 'A', name: 'Cours' }, { letter: 'B', name: 'Réunion' }], defaultType: null,
  customFields: [], rooms: [mercure, { ...mercure, id: 2, name: 'Vénus' }],
};

const form: BookingFormData = {
  mode: 'create', id: null, creator: null, firstDay: '2026-01-01', lastDay: '2027-12-31', roomListSize: 20, isCentered: false,
  cycleDayCount: 0, canSkipPublicHolidays: false, canSkipSchoolHolidays: false, isInSeries: false, asksMail: false, asksExternalEmail: true, areas: [area],
  people: [{ login: 'ALICE', name: 'Martin Alice' }, { login: 'ZOE', name: 'Émile Zoé' }],
  values: {
    roomIds: [1], title: '', description: '', type: null, beneficiary: 'ALICE', externalBeneficiary: null,
    start: { date: '2026-12-30', time: '10:00' }, end: { date: '2026-12-30', time: '10:30' }, duration: { count: 30, unit: 'minutes' },
    customFields: {}, confirmBefore: null, maxParticipants: null, isKeyGiven: false, isMailReceived: false, isBorrowed: false, repetition: null,
  },
};

const NEW = '/editentree?year=2026&month=12&day=30&room=1&page=jour&room_back=0&hour=10&minute=00';

function renderForm(changes: Partial<BookingFormData> = {}, others: FakeApi = {}, path = NEW) {
  const { fetchMock } = renderApp(path, {
    'GET /api/me': { body: session({ user: alice }) },
    'GET /api/booking-form?room=1&date=2026-12-30&time=10%3A00': { body: { ...form, ...changes } },
    'GET /api/booking-form?booking=7': { body: { ...form, mode: 'change', id: 7, ...changes } },
    'POST /api/bookings/check': { body: {} },
    'POST /api/bookings': { body: { ids: [8] } },
    'PUT /api/bookings/7': { body: { ids: [7] } },
    ...others,
  });
  const sent = (method: string, url: string) =>
    fetchMock.mock.calls.filter(([called, options]) => called === url && options?.method === method).map(([, options]) => JSON.parse(String(options?.body)));
  return { fetchMock, sent };
}

const save = () => userEvent.click(screen.getByRole('button', { name: 'save' }));

beforeEach(() => localStorage.clear());

test('demande les champs obligatoires puis enregistre et revient au planning', async () => {
  const { fetchMock, sent } = renderForm();

  await userEvent.type(await screen.findByLabelText(/^namebooker/), ' ');
  await save();
  expect(screen.getByText('you_have_not_enteredbrief_description')).toBeVisible();
  expect(screen.getByText('choose_a_type')).toBeVisible();
  expect(sent('POST', '/api/bookings')).toHaveLength(0);

  await userEvent.type(screen.getByLabelText(/^namebooker/), 'Conseil');
  await userEvent.selectOptions(screen.getByLabelText(/^type/), 'B');
  await userEvent.selectOptions(screen.getByLabelText('rooms'), '2');
  await save();

  await waitFor(() => expect(fetchMock.mock.calls.map(([url]) => url)).toContain('/api/planning/day?area=1&date=2026-12-30'));
  expect(sent('POST', '/api/bookings')).toEqual([
    expect.objectContaining({ roomIds: [1, 2], title: ' Conseil', type: 'B', beneficiary: 'ALICE', duration: { count: 30, unit: 'minutes' }, start: { date: '2026-12-30', time: '10:00' } }),
  ]);
  expect(sent('POST', '/api/bookings')[0]).not.toHaveProperty('end');
});

test('cherche un bénéficiaire sans tenir compte des accents et le garde par défaut', async () => {
  renderForm({ areas: [{ ...area, title: 'beneficiaryName' }] });

  await userEvent.click(await screen.findByLabelText('reservation_au_nom_de'));
  await userEvent.type(screen.getByRole('combobox', { name: 'reservation_au_nom_de' }), 'emi{Enter}');

  expect(screen.getByRole('button', { name: 'reservation_au_nom_de' })).toHaveTextContent('Émile Zoé');
  expect(screen.getByLabelText(/^namebooker/)).toHaveValue('Émile Zoé');
  await userEvent.click(screen.getAllByRole('button', { name: 'definir_par_defaut' })[0]!);
  expect(localStorage.getItem('grr.default.beneficiary')).toBe('ZOE');
});

test('réserve pour une personne extérieure', async () => {
  const { sent } = renderForm({ values: { ...form.values, title: 'Visite', type: 'A' } }, {}, '/editentree?id=7');

  await userEvent.click(await screen.findByLabelText('reservation_au_nom_de'));
  await userEvent.click(screen.getByRole('option', { name: 'personne_exterieure' }));
  await save();
  expect(screen.getByText('you_have_not_enterednom_beneficiaire')).toBeVisible();
  await userEvent.type(screen.getByLabelText('nom_beneficiaire'), 'Max');
  await save();

  expect(sent('PUT', '/api/bookings/7')[0]).toMatchObject({ externalBeneficiary: { name: 'Max', email: '' } });
  expect(sent('PUT', '/api/bookings/7')[0]).not.toHaveProperty('beneficiary');
});

test('montre les conflits et permet à un administrateur de les remplacer', async () => {
  const conflict = {
    status: 409,
    body: {
      error: 'sched_conflict',
      details: { canOverride: true, conflicts: [{ id: 3, title: 'Déjà là', start: { date: '2026-12-30', time: '10:00' }, roomId: 1, areaId: 1 }] },
    },
  };
  const { sent } = renderForm({ values: { ...form.values, title: 'Conseil', type: 'A' } }, { 'POST /api/bookings': conflict, 'POST /api/bookings/check': conflict }, '/editentree?year=2026&month=12&day=30&room=1&hour=10');

  expect(await screen.findByRole('link', { name: 'Déjà là' }, { timeout: 2000 })).toHaveAttribute('href', '/vuereservation?id=3');
  expect(screen.getByText('verif_resa_conflit_gestionnaire')).toBeVisible();
  expect(screen.queryByRole('button', { name: 'del_entry_in_conflict' })).toBeNull();
  await save();
  await userEvent.click(await screen.findByRole('button', { name: 'del_entry_in_conflict' }));

  expect(sent('POST', '/api/bookings').map(({ conflicts }) => conflicts)).toEqual([undefined, 'delete']);
});

test('affiche les options de la ressource et les champs du domaine', async () => {
  const { sent } = renderForm({
    values: { ...form.values, title: 'Conseil' },
    areas: [
      {
        ...area,
        periods: ['M1', 'M2'],
        types: [area.types[0]!],
        rooms: [{ ...mercure, asksDuration: false, asksKey: true, defaultMaxParticipants: 5, canChooseBeneficiary: false }],
        customFields: [
          { id: 4, name: 'Matériel', type: 'checkboxes', isRequired: true, choices: ['Micro', 'Écran'], default: '' },
          { id: 5, name: 'Niveau', type: 'choice', isRequired: false, choices: ['Un', 'Deux'], default: 'Deux' },
        ],
      },
    ],
  });

  await userEvent.selectOptions(await screen.findByLabelText('period', { selector: '#end_period' }), 'M2');
  await userEvent.click(screen.getByLabelText('msg_clef'));
  await save();
  expect(screen.getByText('you_have_not_enteredMatériel')).toBeVisible();
  await userEvent.click(screen.getByLabelText('Écran'));
  await userEvent.click(screen.getByLabelText('Micro'));
  await save();

  const [payload] = sent('POST', '/api/bookings');
  expect(payload).toMatchObject({ type: 'A', isKeyGiven: true, maxParticipants: 5, customFields: { 4: 'Micro|Écran', 5: 'Deux' }, end: { period: 1 } });
  expect(payload).not.toHaveProperty('duration');
  expect(payload).not.toHaveProperty('isBorrowed');
});

test('explique pourquoi le formulaire est refusé', async () => {
  renderForm({}, { 'GET /api/booking-form?booking=7': { status: 403, body: { error: 'norights' } } }, '/editentree?id=7');

  expect(within(await screen.findByRole('alert')).getByText('norights')).toBeVisible();
});

test('répète une réservation chaque semaine', async () => {
  const { sent } = renderForm({ values: { ...form.values, title: 'Conseil', type: 'A' } });

  await userEvent.click(await screen.findByRole('button', { name: /periodicite_titre/ }));
  await userEvent.selectOptions(screen.getByLabelText('rep_type_2', { selector: 'select' }), 'week_1_of_2');
  await save();
  expect(screen.getByText('choose_a_day')).toBeVisible();
  await userEvent.click(screen.getByLabelText('jeudi'));
  await userEvent.clear(screen.getByLabelText('rep_end_date'));
  await userEvent.type(screen.getByLabelText('rep_end_date'), '2027-01-31');
  await save();

  expect(sent('POST', '/api/bookings')[0]).toMatchObject({ changesSeries: false, repetition: { rule: 2, weeksInterval: 2, weekdays: [4], lastDay: '2027-01-31' } });
});

test('modifie toute une série, sans pouvoir la réduire à une réservation', async () => {
  const repetition = { rule: 5, weeksInterval: 1, weekdays: [], rank: 0, weekday: 0, cycleDay: 0, lastDay: '2027-06-30', skipsPublicHolidays: false, skipsSchoolHolidays: false };
  const { sent } = renderForm({}, {
    'GET /api/booking-form?booking=7&series=1': { body: { ...form, mode: 'changeSeries', id: 7, values: { ...form.values, title: 'Conseil', type: 'A', repetition } } },
  }, '/editentree?id=7&edit_type=series');

  expect(await screen.findByRole('heading', { name: 'editseries' })).toBeVisible();
  expect(screen.queryByLabelText('rep_type_0')).toBeNull();
  expect(screen.getByLabelText('rep_type_3')).toHaveValue('5');
  await save();

  expect(sent('PUT', '/api/bookings/7')[0]).toMatchObject({ changesSeries: true, repetition });
});

test('envoie le fichier joint une fois la réservation enregistrée', async () => {
  const alert = vi.spyOn(window, 'alert').mockReturnValue();
  const { fetchMock } = renderForm({ values: { ...form.values, title: 'Conseil', type: 'A' } }, {
    'POST /api/bookings': { status: 201, body: { ids: [12] } },
    'POST /api/bookings/12/attachments': { status: 422, body: { error: 'trop volumineux' } },
  });

  await userEvent.upload(await screen.findByLabelText('fichier_joint', { selector: '[type=file]' }), new File(['x'], 'plan.pdf', { type: 'application/pdf' }));
  expect(screen.getByDisplayValue('plan.pdf')).toBeVisible();
  await save();

  await waitFor(() => expect(alert).toHaveBeenCalledWith('trop volumineux'));
  const upload = fetchMock.mock.calls.find(([url]) => url === '/api/bookings/12/attachments');
  expect((upload?.[1]?.body as unknown as FormData).get('file')).toHaveProperty('name', 'plan.pdf');
});
