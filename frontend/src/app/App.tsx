import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { Suspense } from 'react';

import { useConfig } from '../shared/api/config';
import { I18nProvider } from '../shared/i18n/i18n';
import { ThemeStyles } from './ThemeStyles';

const queryClient = new QueryClient({ defaultOptions: { queries: { retry: false } } });

function ConfiguredApp() {
  const config = useConfig();

  return (
    <I18nProvider defaultLocale={config.defaultLocale} available={config.locales.map(({ code }) => code)}>
      <title>{`GRR - ${config.company}`}</title>
      <ThemeStyles theme={config.theme} />
      <h1>{config.homeTitle}</h1>
    </I18nProvider>
  );
}

export function App() {
  return (
    <QueryClientProvider client={queryClient}>
      <Suspense fallback={null}>
        <ConfiguredApp />
      </Suspense>
    </QueryClientProvider>
  );
}
