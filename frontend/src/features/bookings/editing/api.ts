import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useEffect, useState } from 'react';

import { api, type ApiError } from '../../../shared/api/client';
import type { CalendarDate } from '../../../shared/date';
import { attachFile } from '../attachments/api';
import { refreshBookings, type Moment } from '../api';
import type { Repetition } from '../repetition';

export type DurationUnit = 'periods' | 'minutes' | 'hours' | 'days' | 'weeks';

/** Une heure « HH:MM », ou le numéro d'un créneau intitulé. */
export interface MomentInput {
  date: CalendarDate;
  time?: string;
  period?: number;
}

export interface BookingValues {
  roomIds: number[];
  title: string;
  description: string;
  /** Null tant que rien n'est choisi, comme le nombre de participants. */
  type: string | null;
  beneficiary: string | null;
  /** Personne sans compte, à la place du bénéficiaire. */
  externalBeneficiary: { name: string; email: string } | null;
  start: MomentInput;
  end: MomentInput;
  duration: { count: number; unit: DurationUnit };
  isAllDay: boolean;
  customFields: Record<number, string>;
  confirmBefore: CalendarDate | null;
  isConfirmed: boolean;
  maxParticipants: number | null;
  isKeyGiven: boolean;
  isMailReceived: boolean;
  isBorrowed: boolean;
  /** Null pour une réservation isolée. */
  repetition: Repetition | null;
  notifiesBeneficiary: boolean;
}

export interface CustomField {
  id: number;
  name: string;
  type: 'text' | 'longText' | 'number' | 'choice' | 'checkboxes';
  isRequired: boolean;
  choices: string[];
  default: string;
}

export interface RoomOption {
  id: number;
  name: string;
  description: string;
  isModerated: boolean;
  /** Sinon on choisit la date et l'heure de fin. */
  asksDuration: boolean;
  canChooseBeneficiary: boolean;
  canNotify: boolean;
  /** Étendue maximale d'une série ; null : pas de limite, 0 : pas de série. */
  maxSeriesDays: number | null;
  /** 0 : pas de réservation sous réserve de confirmation. */
  confirmationDays: number;
  asksKey: boolean;
  asksBorrowing: boolean;
  canAttach: boolean;
  /** Null si la réservation ne peut pas être ouverte aux participants. */
  defaultMaxParticipants: number | null;
}

export interface AreaOptions {
  id: number;
  name: string;
  /** 0 pour dimanche. */
  weekStart: number;
  /** Noms des créneaux intitulés ; null si le domaine utilise des heures. */
  periods: string[] | null;
  opening: string;
  closing: string;
  title: 'optional' | 'required' | 'beneficiaryName';
  description: 'optional' | 'required' | 'hidden';
  durationUnits: DurationUnit[];
  types: { letter: string; name: string }[];
  defaultType: string | null;
  customFields: CustomField[];
  rooms: RoomOption[];
}

export interface BookingFormData {
  mode: 'create' | 'change' | 'changeSeries' | 'copy';
  id: number | null;
  creator: string | null;
  firstDay: CalendarDate;
  lastDay: CalendarDate;
  roomListSize: number;
  isCentered: boolean;
  asksMail: boolean;
  asksExternalEmail: boolean;
  /** Longueur du cycle « Jours Cycles » ; 0 s'il n'est pas utilisé. */
  cycleDayCount: number;
  canSkipPublicHolidays: boolean;
  canSkipSchoolHolidays: boolean;
  /** On modifie une seule réservation d'une série : sa répétition est montrée sans pouvoir la changer. */
  isInSeries: boolean;
  areas: AreaOptions[];
  people: { login: string; name: string }[];
  values: Omit<BookingValues, 'isAllDay' | 'isConfirmed' | 'notifiesBeneficiary'>;
}

export interface ConflictDetails {
  /** Id et titre manquent si la personne n'a pas le droit de voir la réservation. */
  conflicts: { id: number | null; title: string | null; start: Moment; roomId: number; areaId: number }[];
  canOverride: boolean;
}

/** @param query réservation à modifier ou à copier, ou place d'une nouvelle réservation */
export function useBookingForm(query: URLSearchParams) {
  return useQuery({
    queryKey: ['booking-form', query.toString()],
    queryFn: () => api.get<BookingFormData>(`/booking-form?${query}`),
    // Les valeurs de départ ne doivent pas changer pendant la saisie
    staleTime: Infinity,
    gcTime: 0,
  });
}

const TYPING_PAUSE = 600;

/** Vérifie pendant la saisie que la place est libre et permise. */
export function useAvailability(id: number | null, payload: object) {
  const body = JSON.stringify({ id, ...payload });
  const [settledBody, setSettledBody] = useState(body);
  useEffect(() => {
    const timer = setTimeout(() => setSettledBody(body), TYPING_PAUSE);
    return () => clearTimeout(timer);
  }, [body]);
  const check = useQuery<true, ApiError>({
    queryKey: ['bookings', 'check', settledBody],
    queryFn: () => api.post('/bookings/check', JSON.parse(settledBody)).then(() => true),
    placeholderData: keepPreviousData,
    retry: false,
    staleTime: 0,
    gcTime: 0,
  });
  const isPending = body !== settledBody || check.isFetching;
  return { isPending, isFree: check.isSuccess, error: check.error };
}

/** @param attachment fichier envoyé une fois la réservation enregistrée */
export function useSaveBooking(id: number | null, attachment: File | null, onSaved: () => void) {
  const queryClient = useQueryClient();
  return useMutation<{ ids: number[] }, ApiError, object>({
    mutationFn: async (payload) => {
      const saved = await (id === null ? api.post<{ ids: number[] }>('/bookings', payload) : api.put<{ ids: number[] }>(`/bookings/${id}`, payload));
      const bookingId = saved.ids[0];
      if (attachment && bookingId !== undefined) {
        // La réservation est déjà enregistrée : un fichier refusé ne doit pas la faire enregistrer deux fois
        await attachFile(bookingId, attachment).catch((error: Error) => window.alert(error.message));
      }
      return saved;
    },
    onSuccess: () => {
      onSaved();
      return refreshBookings(queryClient);
    },
  });
}
