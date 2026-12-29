/** Nombre minimal de caractères de chaque sorte, réglé par l'administrateur. */
export interface PasswordRules {
  length: number;
  lowercase: number;
  uppercase: number;
  digits: number;
  special: number;
  refusesCommon: boolean;
}

type CountedRule = Exclude<keyof PasswordRules, 'refusesCommon'>;

const patterns: Record<Exclude<CountedRule, 'length'>, RegExp> = { lowercase: /[a-z]/g, uppercase: /[A-Z]/g, digits: /[0-9]/g, special: /[\W_]/g };

export const COUNTED_RULES: CountedRule[] = ['length', 'lowercase', 'uppercase', 'digits', 'special'];

export function meetsRule(rules: PasswordRules, rule: CountedRule, password: string): boolean {
  const count = rule === 'length' ? password.length : (password.match(patterns[rule])?.length ?? 0);
  return count >= rules[rule];
}

/** Les mots de passe trop courants, eux, ne sont vérifiés que par l'API. */
export function meetsAllRules(rules: PasswordRules, password: string): boolean {
  return COUNTED_RULES.every((rule) => meetsRule(rules, rule, password));
}
