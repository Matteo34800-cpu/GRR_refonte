import { useSuspenseQuery } from '@tanstack/react-query';

import { api } from '../../../shared/api/client';
import type { Moment } from '../../bookings/api';

export interface Named {
  id: number;
  name: string;
}

export interface SiteDetails {
  code: string;
  name: string;
  isRestricted: boolean;
  address1: string;
  address2: string;
  address3: string;
  postalCode: string;
  city: string;
  country: string;
  phone: string;
  fax: string;
}

export interface AreaRow extends Named {
  isRestricted: boolean;
  /** La dupliquer ou la supprimer demande plus de droits que la modifier. */
  canDelete: boolean;
  rooms: (Named & { description: string; capacity: number; isAvailable: boolean; hasBookingList: boolean; isConfidential: boolean })[];
}

export interface ResourceTree {
  isMultisite: boolean;
  canToggleMultisite: boolean;
  sites: Named[];
  /** Null tant qu'il faut en choisir un. */
  siteId: number | null;
  canAddArea: boolean;
  areas: AreaRow[];
}

export interface AreaDetails {
  name: string;
  position: number;
  isRestricted: boolean;
  /** 0 pour dimanche. */
  weekStart: number;
  displayedDays: number[];
  usesPeriods: boolean;
  periods: string[];
  openingHour: number;
  closingHour: number;
  closingMinutes: number;
  slotSeconds: number;
  defaultDuration: number;
  usesTwentyFourHourFormat: boolean;
  titlePolicy: number;
  descriptionPolicy: number;
  acceptsAttachments: boolean;
  minimumLevelToSeeAttachments: number;
  minimumLevelToAttach: number;
  ipAddress: string;
  maxBookingsPerUser: number;
  /** En minutes, ou en jours avec des créneaux intitulés. */
  maxDuration: number;
  maxSeriesDays: number;
}

export interface AreaForm {
  details: AreaDetails;
  siteId: number | null;
  /** Null sans le module multisite. */
  sites: Named[] | null;
}

export interface RoomDetails {
  name: string;
  description: string;
  position: number;
  minimumLevelToSee: number;
  isAvailable: boolean;
  hasBookingList: boolean;
  isConfidential: boolean;
  hasSheet: boolean;
  showsComment: boolean;
  commentHtml: string;
  asksDuration: boolean;
  capacity: number;
  maxBookingsPerUser: number;
  maxDaysAhead: number;
  minMinutesAhead: number;
  confirmationDays: number;
  minimumLevelToBookForOthers: number;
  allowsPast: boolean;
  locksBookings: boolean;
  isModerated: boolean;
  tracksBorrowing: boolean;
  tracksKeys: boolean;
  participantLevel: number;
  minimumLevelToParticipate: number;
  defaultMaxParticipants: number;
  hasOwnColor: boolean;
  backgroundColor: string;
  textColor: string;
  iconColor: string;
}

export interface RoomForm {
  details: RoomDetails;
  area: Named;
  /** Domaines où la ressource peut être déplacée. */
  areas: Named[];
  /** Un simple gestionnaire ne change ni le nom ni la limite de réservations. */
  canEditAll: boolean;
  hasSites: boolean;
  /** Noms des fichiers, la photo principale en premier. */
  pictures: string[];
}

export interface RoomDeletion {
  name: string;
  bookings: { title: string; start: Moment; end: Moment }[];
}

const useAdminQuery = <Data>(path: string) => useSuspenseQuery({ queryKey: ['admin', path], queryFn: () => api.get<Data>(`/admin/${path}`) }).data;

export const useSites = () => useAdminQuery<(SiteDetails & Named)[]>('sites');
export const useSite = (id: number) => useAdminQuery<SiteDetails>(`sites/${id}`);
export const useResourceTree = (place: string) => useAdminQuery<ResourceTree>(`resources${place}`);
export const useAreaForm = (path: string) => useAdminQuery<AreaForm>(`areas/${path}`);
export const useRoomForm = (path: string) => useAdminQuery<RoomForm>(path);
export const useRoomDeletion = (id: number) => useAdminQuery<RoomDeletion>(`rooms/${id}/deletion`);
