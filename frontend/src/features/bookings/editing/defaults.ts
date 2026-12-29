/** Choix que la personne a demandé de proposer d'office, gardés dans son navigateur. */
type DefaultName = 'beneficiary' | 'type';

const key = (name: DefaultName) => `grr.default.${name}`;

export function savedDefault(name: DefaultName): string | null {
  return localStorage.getItem(key(name));
}

export function saveDefault(name: DefaultName, value: string): void {
  localStorage.setItem(key(name), value);
}

export function forgetDefault(name: DefaultName): void {
  localStorage.removeItem(key(name));
}
