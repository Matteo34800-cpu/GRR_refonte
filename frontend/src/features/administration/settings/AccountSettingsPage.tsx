import { useI18n } from '../../../shared/i18n/i18n';
import { Card } from '../form/Card';
import { NumberField, SelectField, Switch } from '../form/fields';
import { SettingsLayout } from './SettingsLayout';
import { useSettingsForm } from './useSettingsForm';

/** Ce que chacun peut changer dans son compte. */
const CHANGES = {
  allow_users_modify_profil: 'modification_parametres_personnels',
  allow_users_modify_email: 'modification_parametre_email',
  allow_users_modify_telephone: 'modification_parametre_telephone',
  allow_users_modify_mdp: 'modification_mdp',
  allow_users_modify_affichage: 'modification_parametre_affichage',
  allow_users_modify_domaine: 'modification_parametre_domaine',
  allow_users_modify_theme: 'modification_parametre_theme',
  allow_users_modify_langue: 'modification_parametre_langue',
};
const OPTIONS = {
  mail_user_obligatoire: 'mail_user_obligatoire',
  mail_user_unique: 'mail_user_unique',
  allow_my_connections: 'L\'utilisateur a accès à "Mes connexions"',
  allow_my_reservations: 'L\'utilisateur a accès à "Mes réservations"',
};
const PASSWORD_COUNTS = { pass_leng: 'pass_leng_explain', pass_nb_min: 'pass_nb_min', pass_nb_maj: 'pass_nb_maj', pass_nb_ch: 'pass_nb_ch', pass_nb_sp: 'pass_nb_sp' };
const PASSWORD_OPTIONS = { pass_simple: 'pass_faciles', pass_change_conditions: 'pass_change_conditions' };

export const ACCOUNT_LABELS = { ...CHANGES, ...OPTIONS, ...PASSWORD_COUNTS, ...PASSWORD_OPTIONS };

type Values = Record<keyof typeof CHANGES | keyof typeof PASSWORD_COUNTS, number> & Record<keyof typeof OPTIONS | keyof typeof PASSWORD_OPTIONS, boolean>;

const names = <Name extends string>(labels: Record<Name, string>) => Object.keys(labels) as Name[];

export function AccountSettingsPage() {
  const { t } = useI18n();
  const form = useSettingsForm<Values>('admin_page_compte', ACCOUNT_LABELS);
  return (
    <SettingsLayout form={form}>
      <Card title={t('admin_config2')} icon="lock" className="">
        {names(CHANGES).map((name) => (
          <SelectField
            key={name}
            {...form.field(name)}
            columns={[6, 6]}
            choices={[
              [1, t('all')],
              [2, t('all_but_visitors')],
              [5, t('only_administrators')],
            ]}
          />
        ))}
        {names(OPTIONS).map((name) => (
          <Switch key={name} isStrong {...form.field(name)} />
        ))}
      </Card>
      <Card title={t('pwd')} icon="key" className="">
        {names(PASSWORD_COUNTS).map((name) => (
          <NumberField key={name} {...form.field(name)} columns={[6, 6]} min={name === 'pass_leng' ? 1 : 0} />
        ))}
        {names(PASSWORD_OPTIONS).map((name) => (
          <Switch key={name} isStrong className="custom-switch-on-success" {...form.field(name)} />
        ))}
      </Card>
    </SettingsLayout>
  );
}
