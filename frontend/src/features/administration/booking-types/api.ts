import { useSuspenseQuery } from '@tanstack/react-query';

import { api } from '../../../shared/api/client';

export interface BookingTypeDetails {
  name: string;
  /** Une ou deux majuscules : c'est par elles que les réservations désignent leur type. */
  letter: string;
  position: number;
  /** Niveau de droits à partir duquel le type est proposé. */
  minimumLevel: number;
  backgroundColor: string;
  textColor: string;
  iconColor: string;
}

export interface BookingTypeRow extends BookingTypeDetails {
  id: number;
}

export interface BookingTypeList {
  /** « whyKept » : clé du message qui explique pourquoi le type ne peut pas être supprimé. */
  types: (BookingTypeRow & { whyKept: string | null })[];
  /** Lettres de réservations sans type correspondant ; vide pour une réservation sans lettre. */
  missingLetters: string[];
}

export interface AreaBookingTypes {
  areaName: string;
  types: BookingTypeRow[];
  used: number[];
  default: number | null;
}

export const useBookingTypes = () => useSuspenseQuery({ queryKey: ['admin', 'booking-types'], queryFn: () => api.get<BookingTypeList>('/admin/booking-types') }).data;
export const useAreaBookingTypes = (areaId: number) =>
  useSuspenseQuery({ queryKey: ['admin', 'areas', areaId, 'booking-types'], queryFn: () => api.get<AreaBookingTypes>(`/admin/areas/${areaId}/booking-types`) }).data;
