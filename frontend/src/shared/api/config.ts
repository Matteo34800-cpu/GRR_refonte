import { useSuspenseQuery } from '@tanstack/react-query';

import type { CustomLink } from '../ui/CustomLinks';
import { api } from './client';

export interface AppConfig {
  company: string;
  homeTitle: string;
  homeMessageHtml: string;
  headerMessageHtml: string;
  logo: string | null;
  theme: string;
  /** Couleurs du thème « perso », si elles ont été choisies. */
  customColors: string | null;
  /** Feuille de style ajoutée par l'administrateur à tous les thèmes. */
  customCss: string | null;
  loginImage: string | null;
  loginTemplate: 1 | 2;
  loginShowsLogo: boolean;
  loginShowsCompany: boolean;
  loginDisabled: boolean;
  passwordResetEnabled: boolean;
  accountRequestsEnabled: boolean;
  bookingRequestsEnabled: boolean;
  /** La fiche d'une réservation s'ouvre par-dessus le planning, au lieu d'une page. */
  bookingsOpenInPopup: boolean;
  loginLinks: CustomLink[];
  administratorContactUrl: string | null;
  authenticationRequired: boolean;
  defaultLocale: string;
  locales: { code: string; name: string }[];
}

export function useConfig(): AppConfig {
  return useSuspenseQuery({ queryKey: ['config'], queryFn: () => api.get<AppConfig>('/config'), staleTime: Infinity }).data;
}
