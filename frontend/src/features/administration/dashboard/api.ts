import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';

import { api } from '../../../shared/api/client';
import type { Moment } from '../../bookings/api';

export interface Placement {
  id: string;
  /** Sur 12 colonnes. */
  width: number;
}

export interface Dashboard {
  widgets: Placement[];
  hidden: Placement[];
  canSetDefault: boolean;
}

export interface BookingSummary {
  id: number;
  title: string;
  room: string;
  start: Moment;
  creator: string;
  beneficiary: string;
  isPending: boolean;
}

/** Contenu de chaque bloc, par identifiant. */
export interface WidgetContents {
  chiffres: { connected: number; users: number; bookingsToday: number; toDo: number; warnings: number };
  atraiter: { moderations: number | null; bookingRequests: number | null; accountRequests: number | null };
  anomalies: { severity: 'danger' | 'warning' | 'info'; message: string; action: string | null; page: string | null }[];
  version: { installed: string; latest: string | null };
  actualites: { html: string };
  moderation: BookingSummary[];
  activite: { date: string; count: number }[];
  topressources: { month: string; rooms: { name: string; count: number }[] };
  prochaines: BookingSummary[];
  mails: { id: number; date: string; to: string; subject: string; hasFailed: boolean }[];
  connexions: { login: string; start: string; isOpen: boolean }[];
}

const KEY = ['admin', 'dashboard'];

export const useDashboard = () => useQuery({ queryKey: KEY, queryFn: () => api.get<Dashboard>('/admin/dashboard') });
export const useWidget = <Id extends keyof WidgetContents>(id: Id) =>
  useQuery({ queryKey: ['admin', 'widget', id], queryFn: () => api.get<WidgetContents[Id]>(`/admin/dashboard/widgets/${id}`) });

export function useSaveDashboard() {
  const client = useQueryClient();
  return useMutation({
    /** null : revient à la disposition par défaut. */
    mutationFn: (widgets: Placement[] | null) => (widgets ? api.put<void>('/admin/dashboard', { widgets }) : api.delete<void>('/admin/dashboard')),
    onSuccess: () => client.invalidateQueries({ queryKey: KEY }),
  });
}

export const useSaveDefaultDashboard = () => useMutation({ mutationFn: (widgets: Placement[]) => api.put<void>('/admin/dashboard/default', { widgets }) });
