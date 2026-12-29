import { useSearchParams } from 'react-router';

/** Paramètres numériques de l'adresse, avec leurs noms de l'ancienne version. Null si absent. */
export function usePageParams<Name extends string>(...names: Name[]): Record<Name, number | null> {
  const [query] = useSearchParams();
  return Object.fromEntries(names.map((name) => [name, /^\d+$/.test(query.get(name) ?? '') ? Number(query.get(name)) : null])) as Record<Name, number | null>;
}

export function useTextParam(name: string): string | null {
  return useSearchParams()[0].get(name);
}
