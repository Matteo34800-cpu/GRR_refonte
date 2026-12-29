import { useQuery } from '@tanstack/react-query';

import { api } from '../../shared/api/client';

interface Place {
  name: string;
  area: { name: string; isRestricted: boolean };
}

export interface RoomSheet extends Place {
  isAvailable: boolean;
  description: string;
  commentHtml: string;
  capacity: number;
  /** Null : pas de limite. */
  maxBookings: number | null;
  maxAreaBookings: number | null;
  maxDaysAhead: number | null;
  minMinutesAhead: number;
  /** Adresses des photos, la principale en premier. */
  pictures: string[];
}

export interface Person {
  login: string;
  name: string;
  isActive: boolean;
}

export interface RoomAccess extends Place {
  areaAdministrators: Person[];
  managers: Person[];
  followers: Person[];
  areaMembers: Person[];
  /** Null si tout le monde peut réserver. */
  bookers: Person[] | null;
}

export interface AreaAccess {
  name: string;
  isRestricted: boolean;
  administrators: Person[];
  members: Person[];
}

export const useRoomSheet = (id: number) => useQuery({ queryKey: ['rooms', id, 'sheet'], queryFn: () => api.get<RoomSheet>(`/rooms/${id}/sheet`) });
export const useRoomAccess = (id: number) => useQuery({ queryKey: ['rooms', id, 'access'], queryFn: () => api.get<RoomAccess>(`/rooms/${id}/access`) });
export const useAreaAccess = (id: number) => useQuery({ queryKey: ['areas', id, 'access'], queryFn: () => api.get<AreaAccess>(`/areas/${id}/access`) });
