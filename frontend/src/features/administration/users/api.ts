import { useSuspenseQuery } from '@tanstack/react-query';

import { api } from '../../../shared/api/client';
import type { Account, Preferences } from '../../account/api';
import type { DualListItem } from '../form/DualList';

export type Status = Account['status'];

export const STATUS_NAMES: Record<Status, string> = {
  visiteur: 'statut_visitor',
  utilisateur: 'statut_user',
  gestionnaire_utilisateur: 'statut_user_administrator',
  administrateur: 'statut_administrator',
};

export interface UserRow {
  login: string;
  name: string;
  email: string;
  privileges: ('site' | 'area' | 'access' | 'room' | 'users' | 'mails')[];
  status: Status;
  isActive: boolean;
  /** Son mot de passe est vérifié par l'application, et non par un annuaire. */
  isLocal: boolean;
  canEdit: boolean;
  canDelete: boolean;
}

export interface UserDetails {
  lastName: string;
  firstName: string;
  email: string;
  mobilePhone: string;
  landlinePhone: string;
  status: Status;
  isActive: boolean;
  isLocal: boolean;
  mustChangePassword: boolean;
  refusesMails: boolean;
  comment: string;
  preferences: Preferences;
}

export interface FormChoices extends Pick<Account, 'themes' | 'passwordRules' | 'sites' | 'areas'> {
  groups: DualListItem<number>[];
  /** Ceux que cette personne a le droit de donner. */
  statuses: Status[];
}

export interface PlacePrivileges {
  name: string;
  isRestricted: boolean;
  administers: boolean;
  hasAccess: boolean;
  managesAllRooms: boolean;
  managedRooms: string[];
  notifiedRooms: string[];
}

export interface Privileges {
  sites: PlacePrivileges[];
  areas: PlacePrivileges[];
  bookableRooms: { id: number; name: string }[];
}

export interface BlankUser {
  details: UserDetails;
  groups: number[];
  choices: FormChoices;
}

export interface ExistingUser extends BlankUser {
  isSelf: boolean;
  hasTwoFactor: boolean;
  privileges: Privileges;
}

export interface AccountRequest {
  id: number;
  suggestedLogin: string;
  lastName: string;
  firstName: string;
  email: string;
  phone: string;
  comment: string;
  receivedOn: string;
}

export const userPath = (login: string) => `/admin/users/${encodeURIComponent(login)}`;

export const useUsers = () => useSuspenseQuery({ queryKey: ['admin', 'users'], queryFn: () => api.get<UserRow[]>('/admin/users') }).data;
export const useBlankUser = () => useSuspenseQuery({ queryKey: ['admin', 'users', 'new'], queryFn: () => api.get<BlankUser>('/admin/users/new') }).data;
export const useUser = (login: string) => useSuspenseQuery({ queryKey: ['admin', 'users', 'login', login], queryFn: () => api.get<ExistingUser>(userPath(login)) }).data;
export const useAccountRequests = () =>
  useSuspenseQuery({ queryKey: ['admin', 'account-requests'], queryFn: () => api.get<{ defaultStatus: Status; requests: AccountRequest[] }>('/admin/account-requests') }).data;
