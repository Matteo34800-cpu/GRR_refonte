import { useState } from 'react';

import type { CalendarDate } from '../../../shared/date';

export interface CheckedDays {
  has: (day: CalendarDate) => boolean;
  toggle: (day: CalendarDate) => void;
  /** Coche ou décoche plusieurs jours d'un coup. */
  setAll: (days: CalendarDate[], isChecked: boolean) => void;
  clear: () => void;
  list: () => CalendarDate[];
}

/** Jours cochés dans un calendrier. */
export function useCheckedDays(initial: CalendarDate[]): CheckedDays {
  const [days, setDays] = useState(() => new Set(initial));
  const setAll = (changed: CalendarDate[], isChecked: boolean) => setDays((current) => (isChecked ? new Set([...current, ...changed]) : new Set([...current].filter((day) => !changed.includes(day)))));
  return {
    has: (day) => days.has(day),
    toggle: (day) => setAll([day], !days.has(day)),
    setAll,
    clear: () => setDays(new Set()),
    list: () => [...days].sort(),
  };
}
