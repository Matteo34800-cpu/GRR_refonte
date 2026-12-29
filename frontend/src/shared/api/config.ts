import { useSuspenseQuery } from '@tanstack/react-query';

import { api } from './client';

export interface AppConfig {
  company: string;
  homeTitle: string;
  homeMessageHtml: string;
  headerMessageHtml: string;
  logo: string | null;
  theme: string;
  loginShowsLogo: boolean;
  loginShowsCompany: boolean;
  loginDisabled: boolean;
  authenticationRequired: boolean;
  defaultLocale: string;
  locales: { code: string; name: string }[];
}

export function useConfig(): AppConfig {
  return useSuspenseQuery({ queryKey: ['config'], queryFn: () => api.get<AppConfig>('/config'), staleTime: Infinity }).data;
}
