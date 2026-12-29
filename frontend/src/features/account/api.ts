import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';

import { api } from '../../shared/api/client';
import { forgetChosenLocale } from '../../shared/i18n/i18n';
import type { PasswordRules } from '../../shared/password/rules';
import { openPage } from '../authentication/session';
import type { Duration, Moment } from '../bookings/api';
import type { Option } from '../planning/api';

export interface Preferences {
  listType: string;
  site: number;
  area: number;
  /** Identifiant d'une ressource, ou nombre négatif pour une vue de tout le domaine. */
  room: number;
  /** Vide : le choix de l'administrateur. */
  theme: string;
  locale: string;
}

export interface Profile {
  lastName: string;
  firstName: string;
  email: string;
  mobilePhone: string;
  landlinePhone: string;
  preferences: Preferences;
}

export interface Account extends Profile {
  login: string;
  status: 'visiteur' | 'utilisateur' | 'gestionnaire_utilisateur' | 'administrateur';
  /** Ce que l'administrateur laisse changer. */
  can: Record<'name' | 'email' | 'phones' | 'password' | 'listType' | 'places' | 'theme' | 'locale', boolean>;
  emailIsRequired: boolean;
  passwordRules: PasswordRules;
  themes: { id: string; name: string }[];
  /** Null quand l'application n'a pas de sites. */
  sites: Option[] | null;
  areas: (Option & { isRestricted: boolean; site: number | null; rooms: Option[] })[];
}

export interface PasswordChange {
  current: string;
  new: string;
}

export interface OwnBooking {
  id: number;
  start: Moment;
  duration: Duration;
  area: string;
  room: string;
  roomDescription: string;
  title: string;
  description: string;
  type: string;
  updated: Moment;
  state: 'pending' | 'refused' | 'upcoming' | 'past';
  isDeleted: boolean;
}

export interface Connection {
  start: string;
  end: string;
  ip: string;
  userAgent: string;
  referer: string;
  state: 'open' | 'expired' | 'closed';
}

export const useAccount = () => useQuery({ queryKey: ['account'], queryFn: () => api.get<Account>('/account') });
export const useOwnBookings = (all: boolean) => useQuery({ queryKey: ['account', 'bookings', all], queryFn: () => api.get<OwnBooking[]>(`/account/bookings${all ? '?all=1' : ''}`) });
export const useConnections = () => useQuery({ queryKey: ['account', 'connections'], queryFn: () => api.get<Connection[]>('/account/connections') });

export function useSaveAccount() {
  const refresh = useRefresh();
  return useMutation({
    mutationFn: (changes: Profile & { password?: PasswordChange }) => api.put<void>('/account', changes),
    onSuccess: (_, { preferences }) => refresh(preferences.theme),
  });
}

export function useResetPreferences() {
  const refresh = useRefresh();
  return useMutation({ mutationFn: () => api.delete<void>('/account/preferences'), onSuccess: () => refresh('') });
}

export function useChangePassword() {
  const refresh = useRefresh();
  return useMutation({ mutationFn: (password: PasswordChange) => api.put<void>('/account/password', password), onSuccess: () => refresh() });
}

/** Le nom, la langue et le planning d'accueil changent aussitôt ; seul un nouveau thème demande de recharger la page. */
function useRefresh() {
  const client = useQueryClient();
  return async (theme?: string) => {
    if (theme !== undefined && theme !== client.getQueryData<Account>(['account'])?.preferences.theme) {
      openPage('/account?pc=moncompte');
      return;
    }
    forgetChosenLocale();
    await client.invalidateQueries({ predicate: ({ queryKey: [name] }) => name !== 'config' && name !== 'translations' });
  };
}
