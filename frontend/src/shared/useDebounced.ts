import { useEffect, useState } from 'react';

/** Dernière valeur restée la même pendant `delay` millisecondes, pour ne pas interroger l'API à chaque frappe. */
export function useDebounced<T>(value: T, delay: number): T {
  const [settled, setSettled] = useState(value);
  useEffect(() => {
    const timer = setTimeout(() => setSettled(value), delay);
    return () => clearTimeout(timer);
  }, [value, delay]);
  return settled;
}
