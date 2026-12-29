import { useState, type ReactNode } from 'react';
import { Link } from 'react-router';

import { api } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import { FormRow, NumberField, SelectField, Switch, TextField, type Choices } from '../form/fields';
import type { Binding } from '../form/useForm';
import { adminUrl } from '../menu';
import { fieldId, useSettingsForm } from '../settings/useSettingsForm';

type Method = 'bloque' | 'mail' | 'smtp';

interface Values {
  automatic_mail: boolean;
  grr_mail_method: Method;
  mail_serveur_from: string;
  grr_mail_smtp: string;
  grr_mail_Username: string;
  /** Null pour garder le mot de passe enregistré, vide pour l'effacer. */
  grr_mail_Password: string | null;
  grr_mail_from: string;
  grr_mail_fromname: string;
  smtp_secure: string;
  smtp_port: number;
  smtp_verify_peer: boolean;
  smtp_verify_depth: number;
  smtp_allow_self_signed: boolean;
  smtp_verify_peer_name: boolean;
  grr_mail_Bcc: boolean;
  log_mail: boolean;
  log_mail_jours: number;
}

interface Context {
  hasPassword: boolean;
  /** Adresse d'expéditeur que l'administrateur ne peut pas changer, vide sinon. */
  imposedSender: string;
  isServerFunctionDisabled: boolean;
  maxLogDays: number | null;
}

export const MAIL_SERVER_LABELS = {
  automatic_mail: 'title_automatic_mail',
  grr_mail_method: 'Parametres_configuration_envoi_automatique_mails',
  mail_serveur_from: 'Email_expediteur_messages_automatiques',
  grr_mail_smtp: 'Explications_methode_smtp_1',
  grr_mail_Username: 'utilisateur_smtp',
  grr_mail_Password: 'pwd',
  grr_mail_from: 'Email_expediteur_messages_automatiques',
  grr_mail_fromname: 'Nom_expediteur_messages_automatiques',
  smtp_secure: 'smtp_secure',
  smtp_port: 'smtp_port',
  smtp_verify_peer: 'smtp_verify_peer',
  smtp_verify_depth: 'smtp_verify_depth',
  smtp_allow_self_signed: 'smtp_allow_self_signed',
  smtp_verify_peer_name: 'smtp_verify_peer_name',
  grr_mail_Bcc: 'copie_cachee',
  log_mail: 'Activer_log_email',
  log_mail_jours: 'log_mail_jours',
};

const HALVES: [number, number] = [6, 6];
const BOOLEANS: Choices<boolean> = [
  [true, 'True'],
  [false, 'False'],
];

/** Serveur qui envoie les mails, avec de quoi l'essayer. */
export function MailServerPage() {
  const { t } = useI18n();
  const [testAddress, setTestAddress] = useState('');
  const [testResult, setTestResult] = useState<string | null>(null);

  async function sendTest() {
    form.change({ grr_mail_Password: null });
    if (testAddress === '') {
      setTestResult(null);
      return;
    }
    try {
      const { errors } = await api.post<{ errors: string[] }>('/admin/test-mail', { address: testAddress });
      setTestResult(errors.length > 0 ? `${t('admin_msg_mail_test_erreur')} ${errors.join(' ')}` : t('admin_msg_mail_test_ok'));
    } catch (error) {
      setTestResult(`${t('admin_msg_mail_test_erreur')} ${t((error as Error).message)}`);
    }
  }

  const form = useSettingsForm<Values, Context>('admin_mail_serveur', MAIL_SERVER_LABELS, { alsoSave: sendTest });
  const { values, context, field } = form;
  const password = form.bind('grr_mail_Password');

  return (
    <>
      {testResult !== null && (
        <div className="alert alert-info alert-dismissible" role="status">
          <h4>
            <i className="icon fa fa-info" /> {t('admin_email_manager')}
          </h4>
          {testResult}
        </div>
      )}
      <form className="card card-primary card-outline card-tabs" onSubmit={form.submit}>
        <div className="card-body">
          <section>
            <h4 className="page-header">{t('title_automatic_mail')}</h4>
            <p>
              <i>{t('warning_message_mail')}</i>
            </p>
            <p>{t('explain_automatic_mail')}</p>
            <Radio name={fieldId('automatic_mail')} choice={true} label={t('admin_email_manager')} {...form.bind('automatic_mail')} /> - <Link to={adminUrl('admin_email_manager')}>{t('admin_email_manager')}</Link>
            <br />
            <Radio name={fieldId('automatic_mail')} choice={false} label={t('mail_admin_off')} {...form.bind('automatic_mail')} />
          </section>
          <hr />
          <section>
            <h4 className="page-header">{t('Parametres_configuration_envoi_automatique_mails')}</h4>
            <Radio<Method> name={fieldId('grr_mail_method')} choice="bloque" label={t('methode_mail_bloque')} {...form.bind('grr_mail_method')} />
            <br />
            <Radio<Method>
              name={fieldId('grr_mail_method')}
              choice="mail"
              isDisabled={context.isServerFunctionDisabled}
              label={
                <>
                  {t('methode_mail')}
                  {context.isServerFunctionDisabled && <span className="text-danger"> - {t('methode_mail_desactive')}</span>}
                </>
              }
              {...form.bind('grr_mail_method')}
            />
            <br />
            {values.grr_mail_method === 'mail' && (
              <ServerCard title={t('Explications_methode_mail_1')}>
                <TextField
                  {...field('mail_serveur_from')}
                  {...(context.imposedSender !== '' && { value: context.imposedSender, disabled: true })}
                  type="email"
                  columns={HALVES}
                />
              </ServerCard>
            )}
            <Radio<Method> name={fieldId('grr_mail_method')} choice="smtp" label={t('methode_smtp')} {...form.bind('grr_mail_method')} />
            <br />
            <br />
            {values.grr_mail_method === 'smtp' && (
              <ServerCard title={t('Explications_methode_smtp_1')}>
                <TextField {...field('grr_mail_smtp')} columns={HALVES} />
                <TextField {...field('grr_mail_Username')} columns={HALVES} />
                <TextField
                  id={fieldId('grr_mail_Password')}
                  label={t('pwd')}
                  type="password"
                  autoComplete="new-password"
                  placeholder={context.hasPassword ? t('admin_config_ldap_pwd_inchange') : ''}
                  columns={HALVES}
                  value={password.value ?? ''}
                  onChange={(typed) => password.onChange(typed === '' ? null : typed)}
                />
                {context.hasPassword && (
                  <Switch
                    id="p_grr_mail_Password_suppr"
                    className="col-sm-6 offset-sm-6"
                    label={t('admin_pwd_enregistre_supprimer')}
                    isStrong
                    value={password.value === ''}
                    onChange={(isErased) => password.onChange(isErased ? '' : null)}
                  />
                )}
                <TextField {...field('grr_mail_from')} type="email" columns={HALVES} />
                <TextField {...field('grr_mail_fromname')} columns={HALVES} />
                <TextField {...field('smtp_secure')} columns={HALVES} />
                <NumberField {...field('smtp_port')} min={0} max={65535} columns={HALVES} />
                <h5>{t('smtp_param_sup')}</h5>
                <SelectField {...field('smtp_verify_peer')} choices={BOOLEANS} columns={HALVES} />
                <NumberField {...field('smtp_verify_depth')} min={0} columns={HALVES} />
                <SelectField {...field('smtp_allow_self_signed')} choices={BOOLEANS} columns={HALVES} />
                <SelectField {...field('smtp_verify_peer_name')} choices={BOOLEANS} columns={HALVES} />
              </ServerCard>
            )}
            <FormRow id="p_mail_test" label={t('mail_test')} columns={HALVES}>
              <input type="email" id="p_mail_test" className="form-control" value={testAddress} onChange={(event) => setTestAddress(event.target.value)} />
            </FormRow>
            <Switch {...field('grr_mail_Bcc')} isStrong />
            <Switch {...field('log_mail')} isStrong />
            <NumberField
              {...field('log_mail_jours')}
              min={0}
              max={context.maxLogDays ?? undefined}
              tooltip={context.maxLogDays === null ? undefined : t('log_mail_jours_max', { '%max%': context.maxLogDays })}
              columns={HALVES}
            />
          </section>
          <div className="text-center">
            <button type="submit" className="btn btn-primary" disabled={form.isSaving}>
              <i className="fa fa-save" /> {t('save')}
            </button>
          </div>
        </div>
      </form>
    </>
  );
}

function ServerCard({ title, children }: { title: string; children: ReactNode }) {
  return (
    <div className="card card-warning">
      <div className="card-header">
        <h3 className="card-title">{title}</h3>
      </div>
      <div className="card-body">{children}</div>
    </div>
  );
}

function Radio<Value extends string | boolean>({ name, choice, label, isDisabled = false, value, onChange }: Binding<Value> & { name: string; choice: Value; label: ReactNode; isDisabled?: boolean }) {
  const id = `${name}_${String(choice)}`;
  return (
    <>
      <input type="radio" id={id} name={name} disabled={isDisabled} checked={value === choice} onChange={() => onChange(choice)} /> <label htmlFor={id}>{label}</label>
    </>
  );
}
