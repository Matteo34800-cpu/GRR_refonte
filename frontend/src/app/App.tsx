import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { Suspense } from 'react';
import { createBrowserRouter, RouterProvider } from 'react-router';

import { useCurrentUser } from '../features/authentication/session';
import { useConfig } from '../shared/api/config';
import { I18nProvider } from '../shared/i18n/i18n';
import { PageErrorBoundary } from '../shared/ui/PageError';
import { routes } from './routes';
import { ThemeStyles } from './ThemeStyles';

const queryClient = new QueryClient({ defaultOptions: { queries: { retry: false } } });
const router = createBrowserRouter(routes);

function ConfiguredApp() {
  const config = useConfig();
  const user = useCurrentUser();

  return (
    <I18nProvider defaultLocale={user?.locale ?? config.defaultLocale} available={config.locales.map(({ code }) => code)}>
      <title>{`GRR - ${config.company}`}</title>
      <ThemeStyles theme={user?.theme ?? config.theme} customColors={config.customColors} customCss={config.customCss} />
      <RouterProvider router={router} />
    </I18nProvider>
  );
}

/** Rien n'a pu être chargé, pas même les traductions. */
function Unavailable() {
  return (
    <div style={{ textAlign: 'center' }} role="alert">
      <h2>GRR ne répond pas</h2>
      <p>
        <button type="button" onClick={() => window.location.reload()}>
          Réessayer
        </button>
      </p>
    </div>
  );
}

export function App() {
  return (
    <QueryClientProvider client={queryClient}>
      <PageErrorBoundary fallback={() => <Unavailable />}>
        <Suspense fallback={null}>
          <ConfiguredApp />
        </Suspense>
      </PageErrorBoundary>
    </QueryClientProvider>
  );
}
