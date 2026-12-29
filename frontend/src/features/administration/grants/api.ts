import { useSuspenseQuery } from '@tanstack/react-query';

import { api } from '../../../shared/api/client';

/** Droits définis dans Grant.php. */
export type Grant = 'site-administration' | 'site-access' | 'area-administration' | 'area-access' | 'room-management' | 'room-booking';

export interface GrantPlace {
  id: number;
  name: string;
  /** Pour une ressource. « site » : son nom, avec le module multisite. */
  area: { id: number; name: string; site: string | null } | null;
}

export interface GrantHolders {
  /** « group » : nom du groupe dont la personne tient le droit, null s'il lui est donné directement. */
  people: { login: string; name: string; group: string | null }[];
  availablePeople: { login: string; name: string }[];
  groups: number[];
  /** Y compris ceux qui ont déjà le droit. */
  availableGroups: { id: number; name: string }[];
}

export const useGrantPlaces = (grant: Grant) => useSuspenseQuery({ queryKey: ['admin', 'grants', grant], queryFn: () => api.get<GrantPlace[]>(`/admin/grants/${grant}`) }).data;

/** Qui a ce droit sur tous ces lieux à la fois. */
export const useGrantHolders = (grant: Grant, places: number[]) =>
  useSuspenseQuery({ queryKey: ['admin', 'grants', grant, places], queryFn: () => api.get<GrantHolders>(`/admin/grants/${grant}/holders?places=${places.join(',')}`) }).data;
