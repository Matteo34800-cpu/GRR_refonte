import { useI18n } from '../../../shared/i18n/i18n';
import { Switch, TextField } from './fields';
import type { Binding } from './useForm';

interface Props extends Binding<string | null> {
  id: string;
  label: string;
  /** Un mot de passe est déjà enregistré. Il n'est jamais montré. */
  hasStored: boolean;
  columns?: [number, number];
}

/** Mot de passe à garder, remplacer ou effacer. Sa valeur est nulle pour le garder, vide pour l'effacer. */
export function SecretField({ id, label, hasStored, columns, value, onChange }: Props) {
  const { t } = useI18n();
  return (
    <>
      <TextField
        id={id}
        label={label}
        type="password"
        autoComplete="new-password"
        placeholder={hasStored ? t('admin_config_ldap_pwd_inchange') : ''}
        columns={columns}
        value={value ?? ''}
        onChange={(typed) => onChange(typed === '' ? null : typed)}
      />
      {hasStored && <Switch id={`${id}_suppr`} className="col-sm-6 offset-sm-6" label={t('admin_pwd_enregistre_supprimer')} isStrong value={value === ''} onChange={(isErased) => onChange(isErased ? '' : null)} />}
    </>
  );
}
