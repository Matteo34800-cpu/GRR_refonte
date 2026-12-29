import { useI18n } from '../../shared/i18n/i18n';
import { PasswordChecklist } from '../../shared/password/PasswordChecklist';
import { meetsAllRules, type PasswordRules } from '../../shared/password/rules';
import { FieldProblem } from '../../shared/ui/FieldProblem';
import { Field } from './Field';

export const NO_PASSWORD = { current: '', new: '', confirmation: '' };

export type PasswordInput = typeof NO_PASSWORD;

export function isValid(input: PasswordInput, rules: PasswordRules): boolean {
  return input.current !== '' && input.new === input.confirmation && meetsAllRules(rules, input.new);
}

interface Props {
  rules: PasswordRules;
  value: PasswordInput;
  /** Après un essai d'enregistrement, les champs mal remplis sont signalés. */
  isChecked: boolean;
  onChange: (value: PasswordInput) => void;
}

/** Mot de passe actuel, puis le nouveau deux fois. */
export function PasswordFields({ rules, value, isChecked, onChange }: Props) {
  const { t } = useI18n();
  const isNewWrong = isChecked && !(value.new === value.confirmation && meetsAllRules(rules, value.new));
  const isCurrentMissing = isChecked && value.current === '';
  const field = (name: keyof PasswordInput, id: string, label: string, isWrong: boolean) => (
    <Field id={id} label={t(label)} isWide>
      <input
        className={`form-control ${isWrong ? 'is-invalid' : ''}`}
        id={id}
        type="password"
        autoComplete={name === 'current' ? 'current-password' : 'new-password'}
        value={value[name]}
        onChange={(event) => onChange({ ...value, [name]: event.target.value })}
      />
      {name === 'current' && <FieldProblem>{isWrong && t('compte_ancien_mdp_requis')}</FieldProblem>}
    </Field>
  );
  return (
    <>
      {field('current', 'opwd', 'old_pwd', isCurrentMissing)}
      {field('new', 'pwd1', 'new_pwd1', isNewWrong)}
      {field('confirmation', 'pwd2', 'new_pwd2', isNewWrong)}
      <div className="mt-3">
        <PasswordChecklist rules={rules} password={value.new} confirmation={value.confirmation} />
      </div>
    </>
  );
}
