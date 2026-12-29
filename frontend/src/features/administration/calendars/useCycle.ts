import { useSuspenseQuery } from '@tanstack/react-query';

import { api } from '../../../shared/api/client';
import type { CalendarDate } from '../../../shared/date';

interface Cycle {
  firstDay: CalendarDate;
  lastDay: CalendarDate;
  length: number;
  firstNumber: number;
  /** Numéro dans le cycle, ou titre, des jours qui en ont un. */
  days: Record<CalendarDate, string>;
}

export const useCycle = () => useSuspenseQuery({ queryKey: ['admin', 'cycle-days'], queryFn: () => api.get<Cycle>('/admin/cycle-days') }).data;
