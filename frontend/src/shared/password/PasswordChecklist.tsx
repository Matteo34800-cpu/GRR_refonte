import type { ReactNode } from 'react';

import { useI18n } from '../i18n/i18n';
import { Icon } from '../ui/Dropdown';
import { COUNTED_RULES, meetsRule, type PasswordRules } from './rules';

const LABELS = { lowercase: 'pass_x_min', uppercase: 'pass_x_maj', digits: 'pass_x_ch', special: 'pass_x_sp' };

interface Props {
  rules: PasswordRules;
  password: string;
  confirmation: string;
}

export function PasswordChecklist(props: Props) {
  const { t } = useI18n();
  return (
    <div className="mb-3">
      <strong>{t('admin_user_mdp_conditions')}</strong>
      <PasswordConditions {...props} />
    </div>
  );
}

/** Conditions du mot de passe, cochées au fil de la saisie. */
export function PasswordConditions({ rules, password, confirmation }: Props) {
  const { t } = useI18n();
  return (
    <ul className="list-unstyled mb-0" id="mdp_conditions">
      {COUNTED_RULES.filter((rule) => rule === 'length' || rules[rule] > 0).map((rule) => (
        <Condition key={rule} isMet={password === '' ? null : meetsRule(rules, rule, password)}>
          {rules[rule]} {t(rule === 'length' ? 'admin_user_mdp_caracteres' : LABELS[rule] + (rules[rule] > 1 ? 's' : ''))}
        </Condition>
      ))}
      <Condition isMet={password === '' ? null : password === confirmation}>{t('admin_user_mdp_identiques')}</Condition>
      {rules.refusesCommon && (
        <li>
          <Icon name="circle-info" className="text-muted" /> {t('admin_user_mdp_courant')}
        </li>
      )}
    </ul>
  );
}

/** « isMet » vaut null tant que rien n'est saisi. */
function Condition({ isMet, children }: { isMet: boolean | null; children: ReactNode }) {
  const look = isMet === null ? 'fa-regular fa-circle text-muted' : isMet ? 'fa-solid fa-check text-success' : 'fa-solid fa-xmark text-danger';
  return (
    <li>
      <i className={look} role="img" aria-label={isMet === null ? 'à remplir' : isMet ? 'remplie' : 'non remplie'} /> {children}
    </li>
  );
}
