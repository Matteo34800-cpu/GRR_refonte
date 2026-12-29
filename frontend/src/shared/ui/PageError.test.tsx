import { screen } from '@testing-library/react';

import { alice, renderApp, session } from '../test/renderApp';

const admin = { 'GET /api/me': { body: session({ user: alice }) }, 'GET /api/admin/menu': { body: { version: '5', groups: [], pages: ['admin_room', 'admin_edit_ressource'] } } };

describe('Page impossible à afficher', () => {
  it('garde le menu de l’administration quand l’adresse est incomplète', async () => {
    renderApp('/admin/admin.php?p=admin_edit_ressource', admin);
    expect(await screen.findByRole('alert')).toBeInTheDocument();
    expect(screen.getByRole('button', { name: 'returnprev' })).toBeInTheDocument();
    expect(document.querySelector('.main-sidebar')).toBeInTheDocument();
  });

  it('dit qu’une adresse inconnue n’existe pas', async () => {
    renderApp('/adresse-inconnue', { 'GET /api/me': { body: session({ user: alice }) } });
    expect(await screen.findByText('Page introuvable')).toBeInTheDocument();
  });
});
