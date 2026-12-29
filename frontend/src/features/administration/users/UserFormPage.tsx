import type { FormEvent } from 'react';
import { useNavigate } from 'react-router';

import { api } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import { PasswordConditions } from '../../../shared/password/PasswordChecklist';
import type { PasswordRules } from '../../../shared/password/rules';
import { Card } from '../form/Card';
import { DualList } from '../form/DualList';
import { SelectField, Switch, TextField } from '../form/fields';
import { FloatingButtons } from '../form/FloatingButtons';
import { useForm, type Form } from '../form/useForm';
import { useSave } from '../form/useSave';
import { adminUrl } from '../menu';
import { Subtitle } from '../Subtitle';
import { useToasts } from '../toast';
import { useTextParam } from '../usePageParams';
import { STATUS_NAMES, useBlankUser, userPath, useUser, type BlankUser, type ExistingUser, type UserDetails } from './api';
import { PreferencesCard } from './PreferencesCard';
import { PrivilegesCard } from './PrivilegesCard';

const NO_PASSWORD = { password: '', confirmation: '' };

/** Modifie le compte « p_user_login », ou en crée un. */
export function UserFormPage() {
  const { t } = useI18n();
  const login = useTextParam('p_user_login');
  return (
    <>
      <Subtitle>{t(login ? 'change' : 'add')}</Subtitle>
      <div className="row">{login ? <ExistingAccount key={login} login={login} /> : <NewAccount />}</div>
    </>
  );
}

function NewAccount() {
  return <AccountForm user={useBlankUser()} />;
}

function ExistingAccount({ login }: { login: string }) {
  const user = useUser(login);
  return (
    <>
      <AccountForm login={login} user={user} existing={user} />
      <PrivilegesCard privileges={user.privileges} isAdministrator={user.details.status === 'administrateur'} />
    </>
  );
}

interface FormProps {
  login?: string;
  user: BlankUser;
  existing?: ExistingUser;
}

function AccountForm({ login, user: { details, groups, choices }, existing }: FormProps) {
  const { t } = useI18n();
  const toasts = useToasts();
  const navigate = useNavigate();
  const form = useForm(details);
  const { values, bind } = form;
  const others = useForm({ login: '', groups, sendsMail: false, resetsTwoFactor: false });
  const password = useForm(NO_PASSWORD);

  const save = useSave(
    () => {
      const sent = { ...values, ...others.values, password: password.values.password };
      return login ? api.put<undefined>(userPath(login), sent) : api.post<{ login: string }>('/admin/users', sent);
    },
    (created) => {
      password.change(NO_PASSWORD);
      others.change({ resetsTwoFactor: false });
      if (created) {
        if (others.values.sendsMail) {
          toasts.show(values.email ? 'info' : 'warning', values.email ? `${t('admin_user_mail_creation_envoye')} ${values.email}` : t('admin_user_mail_creation_sans_email'));
        }
        return navigate(`${adminUrl('admin_user_modify')}&p_user_login=${encodeURIComponent(created.login)}`, { replace: true });
      }
    },
  );

  function submit(event: FormEvent) {
    event.preventDefault();
    if (values.isLocal && password.values.password !== password.values.confirmation) {
      toasts.show('error', t('wrong_pwd2'));
      return;
    }
    save.mutate();
  }

  return (
    <div className="col-lg-6">
      <form onSubmit={submit}>
        <Card title={t('admin_user_parametres_base')} icon="gear" className="col-12">
          {login ? (
            <TextField id="p_user_login2" label={t('login')} required disabled value={login} onChange={() => undefined} />
          ) : (
            <TextField id="p_user_login" label={t('login')} required autoComplete="off" {...others.bind('login')} />
          )}
          <TextField id="p_nom" label={t('last_name')} required {...bind('lastName')} />
          <TextField id="p_prenom" label={t('first_name')} required {...bind('firstName')} />
          <TextField id="p_email" label={t('mail_user')} type="email" autoComplete="off" {...bind('email')} />
          <TextField id="p_telephone_mobile" label={t('telephone_mobile')} type="tel" maxLength={20} autoComplete="off" {...bind('mobilePhone')} />
          <TextField id="p_telephone_fixe" label={t('telephone_fixe')} type="tel" maxLength={20} autoComplete="off" {...bind('landlinePhone')} />
          <SelectField id="p_statut" label={t('statut')} choices={choices.statuses.map((status) => [status, t(STATUS_NAMES[status])])} {...bind('status')} />
          {!existing?.isSelf && (
            <SelectField
              id="p_etat"
              label={t('activ_no_activ')}
              choices={[
                [true, t('activ_user')],
                [false, t('no_activ_user')],
              ]}
              {...bind('isActive')}
            />
          )}
          <SelectField
            id="p_source"
            label={t('authentification')}
            choices={[
              [true, t('authentification_base_locale')],
              [false, t('authentification_base_externe')],
            ]}
            {...bind('isLocal')}
          />
          {values.isLocal && <PasswordBlock isNew={!login} rules={choices.passwordRules} password={password} details={form} initialMustChange={details.mustChangePassword} />}
          <Switch id="p_desactive_mail" label={<strong>Désactiver l'envoi de mail à cet utilisateur</strong>} {...bind('refusesMails')} />
          {existing?.hasTwoFactor && (
            <Switch id="p_reinit_double_auth" label={<strong>{t('double_auth_admin_reinit')}</strong>} help={t('double_auth_admin_reinit_explication')} {...others.bind('resetsTwoFactor')} />
          )}
          {!login && <Switch id="p_envoi_mail_creation" label={<strong>{t('admin_user_envoi_mail_creation')}</strong>} {...others.bind('sendsMail')} />}
          <div className="form-group" id="p_groupes">
            <strong>{t('groupes')}</strong>
            <DualList items={choices.groups} height={100} {...others.bind('groups')} />
          </div>
          <div className="form-group">
            <label htmlFor="p_commentaire">{t('admin_user_commentaire')}</label>
            <textarea id="p_commentaire" className="form-control" rows={4} value={values.comment} onChange={(event) => form.change({ comment: event.target.value })} />
          </div>
        </Card>
        <PreferencesCard choices={choices} {...bind('preferences')} />
        <FloatingButtons backUrl={adminUrl('admin_user')} isSaving={save.isPending} />
      </form>
    </div>
  );
}

interface PasswordBlockProps {
  isNew: boolean;
  rules: PasswordRules;
  password: Form<typeof NO_PASSWORD>;
  details: Form<UserDetails>;
  initialMustChange: boolean;
}

/** Saisir un mot de passe impose de le changer à la prochaine connexion, sauf si on décoche ensuite. */
function PasswordBlock({ isNew, rules, password: { values, bind }, details, initialMustChange }: PasswordBlockProps) {
  const { t } = useI18n();
  const type = (name: keyof typeof NO_PASSWORD) => ({
    value: values[name],
    onChange: (value: string) => {
      bind(name).onChange(value);
      details.change({ mustChangePassword: (name === 'password' ? value : values.password) !== '' || initialMustChange });
    },
  });
  return (
    <div className="callout callout-info">
      {!isNew && <p className="font-weight-bold">{t('champ_vide_mot_de_passe_inchange')}</p>}
      <TextField id="p_password" label={t('pwd')} type="password" autoComplete="new-password" required={isNew} {...type('password')} />
      <TextField id="p_password2" label={t('confirm_pwd')} type="password" autoComplete="new-password" required={isNew} {...type('confirmation')} />
      <div className="form-group row">
        <div className="col-sm-4">{t('admin_user_mdp_conditions')}</div>
        <div className="col-sm-8">
          <PasswordConditions rules={rules} password={values.password} confirmation={values.confirmation} />
        </div>
      </div>
      <Switch id="p_changepwd" label={<strong>{t('user_change_pwd_connexion')}</strong>} {...details.bind('mustChangePassword')} />
    </div>
  );
}
