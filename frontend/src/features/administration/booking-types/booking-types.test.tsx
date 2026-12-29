import { screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';

import { alice, renderApp, session, type FakeApi } from '../../../shared/test/renderApp';
import type { BookingTypeRow } from './api';

const type = (id: number, letter: string, name: string): BookingTypeRow => ({ id, letter, name, position: id, minimumLevel: 2, backgroundColor: '#112233', textColor: '#ffffff', iconColor: '#000000' });
const course = type(1, 'A', 'Cours');
const meeting = type(2, 'B', 'Réunion');

const renderAdmin = (page: string, responses: FakeApi) =>
  renderApp(`/admin/admin.php?p=${page}`, {
    'GET /api/me': { body: session({ user: alice }) },
    'GET /api/admin/menu': { body: { pages: ['admin_type', 'admin_room', 'admin_overload'], pendingAccountRequests: 0, version: '' } },
    'GET /api/admin/booking-types': { body: { types: [{ ...course, whyKept: 'admin_msg_type_suppr_demande' }, { ...meeting, whyKept: null }], missingLetters: ['Q'] } },
    ...responses,
  });

const sentBody = (fetchMock: ReturnType<typeof renderApp>['fetchMock'], method: string) =>
  JSON.parse(String(fetchMock.mock.calls.find(([, init]) => init?.method === method)?.[1]?.body)) as unknown;

test('la liste explique ce qui bloque une suppression et permet de fusionner', async () => {
  const { fetchMock } = renderAdmin('admin_type', { 'POST /api/admin/booking-types/2/merge': { body: null } });
  expect(await screen.findByRole('button', { name: 'admin_msg_type_suppr_demande' })).toBeDisabled();
  expect(screen.getByRole('button', { name: 'delete' })).toBeEnabled();
  expect(screen.getByRole('alert')).toHaveTextContent('type_resa_manquant_msg Q');

  await userEvent.selectOptions(screen.getByRole('combobox', { name: 'admin_type_fusion_de' }), 'B - Réunion');
  await userEvent.click(screen.getByRole('button', { name: 'admin_type_fusionner' }));
  await waitFor(() => expect(sentBody(fetchMock, 'POST')).toEqual({ into: 1 }));
});

test('modifier un type puis revenir à la liste', async () => {
  const { fetchMock } = renderAdmin('admin_type_modify&p_id_type=2', { 'PUT /api/admin/booking-types/2': { body: null } });
  await userEvent.selectOptions(await screen.findByRole('combobox', { name: 'type_num *' }), 'AB');
  await userEvent.click(screen.getByRole('button', { name: 'save_and_back' }));
  expect(await screen.findByText('admin_type_fusion_titre')).toBeVisible();
  expect(sentBody(fetchMock, 'PUT')).toMatchObject({ letter: 'AB', name: 'Réunion' });
});

test('choisir les types proposés dans un domaine', async () => {
  const { fetchMock } = renderAdmin('admin_type_area&p_id_area=3', {
    'GET /api/admin/areas/3/booking-types': { body: { areaName: 'Étage', types: [course, meeting], used: [1, 2], default: 2 } },
    'PUT /api/admin/areas/3/booking-types': { body: null },
  });
  await userEvent.click(await screen.findByRole('checkbox', { name: 'type_valide_domaine : Réunion' }));
  await userEvent.click(screen.getByRole('radio', { name: 'nobody' }));
  await userEvent.click(screen.getByRole('button', { name: 'save' }));
  await waitFor(() => expect(sentBody(fetchMock, 'PUT')).toEqual({ used: [1], default: null }));
});

test('un champ additionnel confidentiel ne s’affiche ni dans les plannings ni dans les mails', async () => {
  const field = { id: 9, name: 'Matériel', type: 'text', choices: '', isRequired: false, isShownInPlanning: true, isShownInMails: true, isConfidential: false, notifiedEmails: '' };
  const { fetchMock } = renderAdmin('admin_overload', {
    'GET /api/admin/custom-fields': { body: [{ id: 3, name: 'Étage', fields: [field] }] },
    'PUT /api/admin/custom-fields/9': { body: null },
  });
  const card = within(await screen.findByRole('region', { name: 'match_area : Étage' }));
  await userEvent.selectOptions(card.getByRole('combobox', { name: 'fieldtype' }), 'type_list');
  await userEvent.type(card.getByRole('textbox', { name: 'Liste_des_champs' }), 'Micro|&Écran');
  await userEvent.click(card.getByRole('checkbox', { name: 'champ_confidentiel' }));
  expect(card.getByRole('checkbox', { name: 'affiche_dans_les_mails' })).toBeDisabled();
  await userEvent.click(card.getByRole('button', { name: 'save' }));
  await waitFor(() => expect(sentBody(fetchMock, 'PUT')).toMatchObject({ type: 'list', choices: 'Micro|&Écran', isShownInPlanning: false, isShownInMails: false, isConfidential: true }));
});
