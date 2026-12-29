import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { Suspense } from 'react';
import { createBrowserRouter, Outlet, RouterProvider, useLocation } from 'react-router';

import { AppInstallation } from '../features/app-installation/AppInstallation';
import { sessionQuery, useCurrentUser } from '../features/authentication/session';
import { configQuery, useConfig } from '../shared/api/config';
import { I18nProvider } from '../shared/i18n/i18n';
import { isAdministration, ThemeStyles } from '../shared/ui/ThemeStyles';
import { routes } from './routes';
import { StartupError } from './StartupError';

const queryClient = new QueryClient({ defaultOptions: { queries: { retry: false } } });
const router = createBrowserRouter([
  { path: 'installation/maj.php', lazy: async () => ({ Component: (await import('../features/installation/UpgradePage')).UpgradePage }) },
  // Avant l'installation, il n'y a encore ni réglages ni traductions du site
  { path: 'installation/*', lazy: async () => ({ Component: (await import('../features/installation/InstallationPage')).InstallationPage }) },
  { element: <Site />, loader: prefetchSite, shouldRevalidate: () => false, errorElement: <StartupError />, children: routes },
]);

/** Les réglages et la session servent à toutes les pages : ils sont demandés ensemble, sans attendre l'affichage. */
function prefetchSite() {
  void queryClient.prefetchQuery(configQuery);
  void queryClient.prefetchQuery(sessionQuery);
  return null;
}

/** Ce qui entoure toutes les pages d'un GRR installé : langue, titre et habillage. */
function Site() {
  const config = useConfig();
  const user = useCurrentUser();
  const { pathname } = useLocation();

  return (
    <I18nProvider defaultLocale={user?.locale ?? config.defaultLocale} available={config.locales.map(({ code }) => code)}>
      <title>{`GRR - ${config.company}`}</title>
      <ThemeStyles theme={user?.theme ?? config.theme} customColors={config.customColors} customCss={config.customCss} />
      <Outlet />
      {!isAdministration(pathname) && <AppInstallation />}
    </I18nProvider>
  );
}

export function App() {
  return (
    <QueryClientProvider client={queryClient}>
      <Suspense fallback={null}>
        <RouterProvider router={router} />
      </Suspense>
    </QueryClientProvider>
  );
}
