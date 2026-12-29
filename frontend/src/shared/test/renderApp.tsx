import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { render } from '@testing-library/react';
import { Suspense } from 'react';
import { createMemoryRouter, RouterProvider } from 'react-router';

import { routes } from '../../app/routes';
import type { Session } from '../../features/authentication/session';
import type { AppConfig } from '../api/config';
import { I18nProvider } from '../i18n/i18n';

const config: AppConfig = {
  company: 'Lycée A & B',
  homeTitle: 'Réservations',
  homeMessageHtml: 'Bienvenue',
  headerMessageHtml: '',
  logo: null,
  theme: 'default',
  customColors: null,
  customCss: null,
  loginImage: null,
  loginTemplate: 1,
  loginShowsLogo: false,
  loginShowsCompany: true,
  loginDisabled: false,
  passwordResetEnabled: false,
  accountRequestsEnabled: false,
  bookingRequestsEnabled: false,
  bookingsOpenInPopup: false,
  singleSignOn: null,
  loginLinks: [],
  administratorContactUrl: null,
  authenticationRequired: true,
  defaultLocale: 'fr-fr',
  locales: [
    { code: 'fr-fr', name: 'Français' },
    { code: 'en-gb', name: 'English' },
  ],
};

export type FakeApi = Record<string, { status?: number; body: unknown }>;

/** Affiche une page de l'application avec une fausse API. Les textes affichés sont les clés de traduction. */
export function renderApp(path: string, responses: FakeApi = {}) {
  const api: FakeApi = {
    'GET /api/config': { body: config },
    'GET /api/me': { body: session() },
    'GET /api/translations/fr-fr': { body: {} },
    'GET /api/translations/en-gb': { body: { connect: 'Sign in' } },
    ...responses,
  };
  const fetchMock = vi.fn((url: string, { method = 'GET' }: RequestInit = {}) => {
    const response = api[`${method} ${url}`];
    const body = response?.status === 204 ? null : JSON.stringify(response ? response.body : {});
    return Promise.resolve(new Response(body, { status: response ? (response.status ?? 200) : 404 }));
  });
  vi.stubGlobal('fetch', fetchMock);

  render(
    <QueryClientProvider client={new QueryClient({ defaultOptions: { queries: { retry: false } } })}>
      <Suspense fallback={null}>
        <I18nProvider defaultLocale="fr-fr" available={['fr-fr', 'en-gb']}>
          <RouterProvider router={createMemoryRouter(routes, { initialEntries: [path] })} />
        </I18nProvider>
      </Suspense>
    </QueryClientProvider>,
  );
  return { fetchMock };
}

export function session(overrides: Partial<Session> = {}): Session {
  return { user: null, permissions: { administrate: false, search: false, requestBooking: false, twoFactor: false, myConnections: false, myBookings: false }, signOut: { isOffered: true, portalUrl: null }, headerLinks: [], hasAnnouncement: false, pendingModerations: 0, pendingRequests: 0, pendingAccountRequests: 0, connectedUsers: null, ...overrides };
}

export function withConfig(overrides: Partial<AppConfig>): FakeApi {
  return { 'GET /api/config': { body: { ...config, ...overrides } } };
}

export const alice = {
  login: 'ALICE',
  firstName: 'Alice',
  lastName: 'Martin',
  mustChangePassword: false, mustCompleteName: false,
  theme: null,
  locale: null,
} as const;
