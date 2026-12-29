import { queryOptions, useSuspenseQuery } from '@tanstack/react-query';

import { api } from '../../shared/api/client';
import { forgetChosenLocale } from '../../shared/i18n/i18n';
import type { CustomLink } from '../../shared/ui/CustomLinks';
import { skipAutomaticSignOn } from './singleSignOn';
import { showAnnouncementAgain } from '../content/closedAnnouncement';

export interface CurrentUser {
  login: string;
  firstName: string;
  lastName: string;
  mustChangePassword: boolean;
  mustCompleteName: boolean;
  theme: string | null;
  locale: string | null;
}

export interface Session {
  user: CurrentUser | null;
  permissions: { administrate: boolean; search: boolean; requestBooking: boolean; twoFactor: boolean; myConnections: boolean; myBookings: boolean };
  /** Lien de déconnexion, que l'adresse d'un portail peut remplacer. */
  signOut: { isOffered: boolean; portalUrl: string | null };
  /** Liens ajoutés au bandeau par l'administrateur. */
  headerLinks: CustomLink[];
  hasAnnouncement: boolean;
  /** Réservations que cette personne doit accepter ou refuser. */
  pendingModerations: number;
  /** Demandes reçues par le formulaire public, à accepter ou refuser. */
  pendingRequests: number;
  /** Demandes de création de compte à traiter. */
  pendingAccountRequests: number;
  /** Nombre de personnes connectées, visible des seuls administrateurs. */
  connectedUsers: number | null;
}

export const sessionQuery = queryOptions({ queryKey: ['me'], queryFn: () => api.get<Session>('/me') });

export function useSession(): Session {
  return useSuspenseQuery(sessionQuery).data;
}

export function useCurrentUser(): CurrentUser | null {
  return useSession().user;
}

/** Vérifie le mot de passe et renvoie l'adresse à ouvrir ensuite : la page demandée, ou la saisie du code reçu par mail. */
export async function signIn(login: string, password: string, returnUrl: string | null): Promise<string> {
  const { needsCode } = await api.post<{ needsCode?: boolean }>('/login', { login, password });
  if (needsCode) {
    return `/doubleauth${returnUrl ? `?url=${encodeURIComponent(returnUrl)}` : ''}`;
  }
  forgetPreviousSession();
  return safeReturnPath(returnUrl);
}

/** Termine une connexion en deux étapes. */
export async function signInWithCode(code: string, trustDevice: boolean): Promise<void> {
  await api.post('/login/code', { code, trustDevice });
  forgetPreviousSession();
}

function forgetPreviousSession(): void {
  showAnnouncementAgain();
  forgetChosenLocale();
}

/** Ferme la session et renvoie l'adresse à ouvrir ensuite. */
export async function signOut(authenticationRequired: boolean): Promise<string> {
  // Sinon, la connexion unique reconnecterait aussitôt
  skipAutomaticSignOn();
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
