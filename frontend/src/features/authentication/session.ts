import { useSuspenseQuery } from '@tanstack/react-query';

import { api } from '../../shared/api/client';
import { forgetChosenLocale } from '../../shared/i18n/i18n';

export interface CurrentUser {
  login: string;
  firstName: string;
  lastName: string;
  status: 'visiteur' | 'utilisateur' | 'gestionnaire_utilisateur' | 'administrateur';
  mustChangePassword: boolean;
  theme: string | null;
  locale: string | null;
}

export function useCurrentUser(): CurrentUser | null {
  return useSuspenseQuery({ queryKey: ['me'], queryFn: () => api.get<{ user: CurrentUser | null }>('/me') }).data.user;
}

export async function signIn(login: string, password: string): Promise<void> {
  await api.post('/login', { login, password });
  forgetChosenLocale();
}

/** Ferme la session et renvoie l'adresse à ouvrir ensuite. */
export async function signOut(authenticationRequired: boolean): Promise<string> {
  const { redirectUrl } = await api.post<{ redirectUrl: string | null }>('/logout');
  forgetChosenLocale();
  return redirectUrl ?? (authenticationRequired ? '/deconnexion' : '/');
}

/** Page demandée avant la connexion, seulement si elle appartient à l'application. */
export function safeReturnPath(url: string | null): string {
  if (!url) {
    return '/';
  }
  const target = new URL(url, window.location.origin);
  return target.origin === window.location.origin ? target.pathname + target.search : '/';
}

/** Recharge toute la page : le thème, la langue et les données dépendent de la personne connectée. */
export function openPage(url: string): void {
  window.location.assign(url);
}
