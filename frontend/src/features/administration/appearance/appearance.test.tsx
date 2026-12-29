import { screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';

import { alice, renderApp, session, type FakeApi } from '../../../shared/test/renderApp';
import { COLOR_GROUPS } from './colors';

const renderAdmin = (page: string, responses: FakeApi) =>
  renderApp(`/admin/admin.php?p=${page}`, {
    'GET /api/me': { body: session({ user: alice }) },
    'GET /api/admin/menu': { body: { pages: [page], pendingAccountRequests: 0, version: '5' } },
    ...responses,
  });
type FetchMock = ReturnType<typeof renderApp>['fetchMock'];
const sent = (fetchMock: FetchMock) =>
  fetchMock.mock.calls.filter(([, init]) => init?.method && init.method !== 'GET').map(([url, init]) => [init?.method, url, init?.body ? (JSON.parse(String(init.body)) as unknown) : null]);

test('les couleurs et le CSS s’enregistrent', async () => {
  const values = Object.fromEntries(COLOR_GROUPS.flatMap(([, colors]) => colors).map(([name]) => [name, '#ffffff']));
  const { fetchMock } = renderAdmin('admin_couleurs', {
    'GET /api/admin/settings/admin_couleurs': { body: { values, context: { css: 'a {}' } } },
    'PUT /api/admin/settings/admin_couleurs': { body: { notices: [] } },
    'PUT /api/admin/styles/css': { body: null },
    'DELETE /api/admin/styles/colors': { body: null },
  });

  const color = within(await screen.findByRole('group', { name: 'link' })).getByRole('textbox');
  await userEvent.clear(color);
  await userEvent.type(color, '#123456');
  await userEvent.click(screen.getByRole('button', { name: 'save' }));
  await waitFor(() => expect(sent(fetchMock)).toEqual([['PUT', '/api/admin/settings/admin_couleurs', { ...values, sp_lien_classique: '#123456' }]]));
  await userEvent.click(screen.getByRole('button', { name: 'default' }));
  await waitFor(() => expect(color).toHaveValue('#ffffff'));

  await userEvent.click(screen.getByRole('tab', { name: 'CSS' }));
  const css = screen.getByRole('textbox', { name: 'admin_couleurs_css_perso' });
  expect(css).toHaveValue('a {}');
  await userEvent.type(css, ' b');
  await userEvent.click(screen.getByRole('button', { name: 'save' }));
  await waitFor(() => expect(sent(fetchMock).at(-1)).toEqual(['PUT', '/api/admin/styles/css', { css: 'a {} b' }]));
});

test('un lien s’ajoute, se modifie et se supprime', async () => {
  const link = { id: 'abc', title: 'Aide', url: '/aide', minimumStatus: 'nc', opensNewTab: false, order: 3 };
  const { fetchMock } = renderAdmin('admin_page', {
    'GET /api/admin/links': { body: [{ place: 1, statuses: ['nc', 'visiteur'], links: [link] }, { place: 2, statuses: ['nc'], links: [] }] },
    'POST /api/admin/links': { body: null },
    'PUT /api/admin/links/abc': { body: null },
    'DELETE /api/admin/links/abc': { body: null },
  });
  const [, added, existing] = within(await screen.findByRole('region', { name: 'admin_page_menu' })).getAllByRole('row') as [HTMLElement, HTMLElement, HTMLElement];

  await userEvent.type(within(added).getByRole('textbox', { name: 'fieldname' }), 'Site');
  await userEvent.type(within(added).getByRole('textbox', { name: 'link' }), 'https://a.fr');
  await userEvent.click(within(added).getByRole('button', { name: 'add' }));
  await waitFor(() => expect(sent(fetchMock)).toEqual([['POST', '/api/admin/links', { place: 1, title: 'Site', url: 'https://a.fr', minimumStatus: 'visiteur', opensNewTab: true, order: 0 }]]));

  await userEvent.click(within(existing).getByRole('checkbox'));
  await userEvent.click(within(existing).getByRole('button', { name: 'save' }));
  await waitFor(() => expect(sent(fetchMock).at(-1)).toEqual(['PUT', '/api/admin/links/abc', { title: 'Aide', url: '/aide', minimumStatus: 'nc', opensNewTab: true, order: 3 }]));

  await userEvent.click(within(existing).getByRole('button', { name: 'delete' }));
  await userEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'YES' }));
  await waitFor(() => expect(sent(fetchMock).at(-1)?.[0]).toBe('DELETE'));
});
