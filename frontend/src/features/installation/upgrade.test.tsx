import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { fireEvent, render, screen } from '@testing-library/react';
import { Suspense } from 'react';
import { MemoryRouter } from 'react-router';

import { UpgradePage } from './UpgradePage';

// jsdom ne charge pas les feuilles de style, que React attend avant d'afficher
vi.mock('../../shared/ui/ThemeStyles', () => ({ DefaultStyles: () => null }));

function open(answers: Response[]) {
  let isNeeded = true;
  vi.stubGlobal('fetch', (_url: string, { method }: RequestInit) => {
    if (method === 'GET') {
      return Promise.resolve(Response.json({ isNeeded, version: '3.2.0', newVersion: '0500000', locale: 'fr-fr', texts: { version_trop_ancienne: 'Trop ancienne' } }));
    }
    const answer = answers.shift() ?? Response.error();
    isNeeded = !answer.ok;
    return Promise.resolve(answer);
  });
  render(
    <QueryClientProvider client={new QueryClient()}>
      <Suspense fallback={null}>
        <MemoryRouter>
          <UpgradePage />
        </MemoryRouter>
      </Suspense>
    </QueryClientProvider>,
  );
}

const update = async () => fireEvent.click(await screen.findByRole('button', { name: 'maj_submit_update' }));

describe('Mise à jour de la base', () => {
  it('annonce les versions, met à jour puis ramène à l’accueil', async () => {
    open([new Response(null, { status: 204 })]);
    expect(await screen.findByText(/maj_version_bdd3\.2\.0/)).toBeInTheDocument();
    expect(screen.getByText('0500000')).toBeInTheDocument();
    await update();
    expect(await screen.findByText('maj_no_update_to_do')).toBeInTheDocument();
    expect(screen.getByRole('link', { name: 'welcome' })).toHaveAttribute('href', '/');
  });

  it('explique un refus et laisse recommencer', async () => {
    open([Response.json({ error: 'version_trop_ancienne' }, { status: 409 })]);
    await update();
    expect(await screen.findByRole('alert')).toHaveTextContent('Trop ancienne');
    expect(screen.getByRole('button', { name: 'maj_submit_update' })).toBeEnabled();
  });
});
