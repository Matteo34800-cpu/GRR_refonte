import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { fireEvent, render, screen } from '@testing-library/react';
import { Suspense } from 'react';
import { createMemoryRouter, RouterProvider } from 'react-router';

import type { Installation } from './api';
import { InstallationPage } from './InstallationPage';

// jsdom ne charge pas les feuilles de style, que React attend avant d'afficher
vi.mock('../../shared/ui/ThemeStyles', () => ({ AdministrationStyles: () => null }));

const server = {
  connectionFile: { name: 'connect.inc.php', isWritable: true },
  php: { version: '8.3.6', minimum: '8.3.0' },
  minimumMysql: '5.7.9',
  minimumMariaDb: '10.4.3',
  extensions: [{ name: 'gd', isLoaded: false }],
  folders: [],
  timezone: 'UTC',
  timezones: ['Europe/Paris', 'UTC'],
};
const missing: Installation = { state: 'missing', missingTables: [], version: '5.0.0', locale: 'fr-fr', locales: [{ code: 'fr-fr', name: 'Français' }], texts: {}, server };

function open(installation: Installation, answers: Record<string, unknown> = {}) {
  const requests: [string, unknown][] = [];
  vi.stubGlobal('fetch', (url: string, { method, body }: RequestInit) => {
    if (method === 'GET') {
      return Promise.resolve(Response.json(installation));
    }
    requests.push([url, JSON.parse(body as string)]);
    const answer = answers[url];
    return Promise.resolve(answer ? Response.json(answer) : new Response(null, { status: 204 }));
  });
  render(
    <QueryClientProvider client={new QueryClient()}>
      <Suspense fallback={null}>
        <RouterProvider router={createMemoryRouter([{ path: 'installation/*', element: <InstallationPage /> }], { initialEntries: ['/installation'] })} />
      </Suspense>
    </QueryClientProvider>,
  );
  return requests;
}

const type = (label: string, value: string) => fireEvent.change(screen.getByLabelText(label), { target: { value } });
const next = () => fireEvent.click(screen.getByRole('button', { name: 'suivant' }));

describe('Installation', () => {
  it('va de la connexion au serveur jusqu’au premier administrateur', async () => {
    const requests = open(missing, { '/api/installation/databases': { host: '', databases: ['ecole'] } });
    fireEvent.click(await screen.findByRole('button', { name: 'installer' }));
    type('utilisateur', 'grr');
    type('mot_de_passe', 'secret');
    next();

    fireEvent.click(await screen.findByLabelText('ecole'));
    next();

    await screen.findByLabelText('nom_grr');
    type('mdp *', 'Secret-1234');
    type('mdp_confirmer *', 'autre');
    next();
    expect(await screen.findByRole('alert')).toHaveTextContent('mdp_erreur');
    expect(requests).toHaveLength(2);

    type('mdp_confirmer *', 'Secret-1234');
    next();
    await screen.findByText('etape4_texte');
    next();
    expect(screen.getByRole('link', { name: 'se_connecter' })).toHaveAttribute('href', '/login');

    const connection = { host: '', port: 3306, user: 'grr', password: 'secret', database: 'ecole', tablePrefix: 'grr' };
    expect(requests[1]).toEqual(['/api/installation/database', { connection, isNew: false }]);
    expect(requests[2]?.[1]).toMatchObject({ connection, site: { password: 'Secret-1234', locale: 'fr-fr' } });
  });

  it('reste fermée quand GRR est configuré, et nomme les tables qui manquent', async () => {
    open({ ...missing, state: 'tables_missing', missingTables: ['grr_entry'], server: null });
    expect(await screen.findByText(/erreur_tables grr_entry/)).toBeInTheDocument();
    expect(screen.queryByRole('button', { name: 'installer' })).not.toBeInTheDocument();
  });
});
