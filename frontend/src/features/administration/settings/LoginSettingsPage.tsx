import { useState } from 'react';
import { Link } from 'react-router';

import { useConfig } from '../../../shared/api/config';
import { useI18n } from '../../../shared/i18n/i18n';
import { Card } from '../form/Card';
import { FormRow, NumberField, SelectField, Switch, TextField } from '../form/fields';
import { adminUrl } from '../menu';
import { DisplayTable } from './DisplayTable';
import { ImageField, uploadImage } from './ImageField';
import { SettingsLayout } from './SettingsLayout';
import { TemplateChoice } from './TemplateChoice';
import { useSettingsForm, type SettingsForm } from './useSettingsForm';

interface Values {
  disable_login: boolean;
  ip_autorise: string;
  horaireconnexionde: string;
  horaireconnexiona: string;
  sessionMaxLength: number;
  url_disconnect: string;
  connexion_echecs_max: number;
  connexion_duree_blocage: number;
  login_template: number;
  title_home_page: string;
  message_home_page: string;
  login_logo: boolean;
  login_nom: boolean;
  fct_crea_cpt: boolean;
  fct_crea_cpt_login: number;
  fct_crea_cpt_statut: number;
  fct_crea_cpt_captcha: boolean;
  fct_reinit_mdp: boolean;
  fct_reinit_mdp_captcha: boolean;
  fct_reinit_mdp_duree: number;
  double_auth: number;
  double_auth_confiance: number;
}

interface Context {
  mailEnabled: boolean;
  hasSiteUrl: boolean;
  uniqueEmails: boolean;
}

export const LOGIN_LABELS = {
  disable_login: 'disable_login_on',
  ip_autorise: 'title_ip_autorise',
  horaireconnexionde: 'title_horaire_autorise',
  horaireconnexiona: 'through',
  sessionMaxLength: 'session_max_length',
  url_disconnect: 'Url_de_deconnexion',
  connexion_echecs_max: 'connexion_echecs_max',
  connexion_duree_blocage: 'connexion_duree_blocage',
  login_template: 'admin_connexion_template',
  title_home_page: 'title_home_page',
  message_home_page: 'message_home_page',
  login_logo: 'admin_logo',
  login_nom: 'company',
  fct_crea_cpt: 'Demande de création de compte',
  fct_crea_cpt_login: 'admin_connexion_format_identifiant',
  fct_crea_cpt_statut: 'admin_connexion_statut_defaut',
  fct_crea_cpt_captcha: 'captcha_utiliser',
  fct_reinit_mdp: 'reinit_mdp_admin_activer',
  fct_reinit_mdp_duree: 'reinit_mdp_admin_duree',
  fct_reinit_mdp_captcha: 'captcha_utiliser',
  double_auth: 'double_auth_titre',
  double_auth_confiance: 'double_auth_admin_confiance',
};

const LOGIN_FORMATS = ['NOM', 'NOM.PRENOM', 'NOMPRENOM', 'PRENOM', 'P.NOM', 'PNOM', 'PR.NOM', 'PRENOM.NOM', 'PRENOMNOM'];
const HALF: [number, number] = [6, 6];

type Form = SettingsForm<Values, Context>;

export function LoginSettingsPage() {
  const [file, setFile] = useState<File | null>(null);
  const form = useSettingsForm<Values, Context>('admin_page_connexion', LOGIN_LABELS, { alsoSave: () => uploadImage('login', file).then(() => setFile(null)) });
  return (
    <SettingsLayout form={form}>
      <RestrictionsCard form={form} />
      <AppearanceCard form={form} file={file} onFileChange={setFile} />
      <AccountRequestsCard form={form} />
      <PasswordResetCard form={form} />
      <TwoFactorCard form={form} />
    </SettingsLayout>
  );
}

function RestrictionsCard({ form: { field } }: { form: Form }) {
  const { t } = useI18n();
  const from = field('horaireconnexionde');
  const to = field('horaireconnexiona');
  return (
    <Card title={t('admin_config2')} icon="lock" className="">
      <Switch isStrong className="custom-switch-on-danger" {...field('disable_login')} />
      <i>{t('explain_disable_login')}</i>
      <hr />
      <TextField className="is-warning" {...field('ip_autorise')} />
      <i>{t('explain_ip_autorise')}</i>
      <hr />
      <div className="form-group row">
        <label className="col-sm-3" htmlFor={from.id}>
          {from.label}
        </label>
        <div className="col-sm-2">
          <input type="time" id={from.id} className="form-control" value={from.value} onChange={(event) => from.onChange(event.target.value)} />
        </div>
        <label className="col-sm-1" htmlFor={to.id}>
          {to.label}
        </label>
        <div className="col-sm-2">
          <input type="time" id={to.id} className="form-control" value={to.value} onChange={(event) => to.onChange(event.target.value)} />
        </div>
      </div>
      <i>{t('explain_horaire_autorise')}</i>
      <hr />
      <NumberField columns={HALF} min={1} {...field('sessionMaxLength')} />
      <i>{t('explain_session_max_length')}</i>
      <hr />
      <TextField {...field('url_disconnect')} />
      <i>{t('Url_de_deconnexion_explain')}</i>
      <p>
        <i>{t('Url_de_deconnexion_explain2')}</i>
      </p>
      <hr />
      <NumberField columns={HALF} note="(1)" min={0} max={100} {...field('connexion_echecs_max')} />
      <NumberField columns={HALF} note="(1)" min={1} max={1440} {...field('connexion_duree_blocage')} />
      <i>
        <sup>(1)</sup> {t('connexion_blocage_explain')}
      </i>
    </Card>
  );
}

function AppearanceCard({ form: { field }, file, onFileChange }: { form: Form; file: File | null; onFileChange: (file: File | null) => void }) {
  const { t } = useI18n();
  const { loginImage } = useConfig();
  const message = field('message_home_page');
  return (
    <Card title={t('admin_config6')} icon="brush" className="">
      <TemplateChoice {...field('login_template')} />
      <TextField {...field('title_home_page')} />
      <FormRow id={message.id} label={message.label}>
        <textarea id={message.id} className="form-control" rows={4} value={message.value} onChange={(event) => message.onChange(event.target.value)} />
      </FormRow>
      <DisplayTable choices={[field('login_logo'), field('login_nom')]} />
      <p>{t('choisir_image_login')}</p>
      <ImageField image="login" label={t('select_fichier')} url={loginImage} file={file} onChange={onFileChange} />
    </Card>
  );
}

function AccountRequestsCard({ form: { field, values } }: { form: Form }) {
  const { t } = useI18n();
  return (
    <Card title={t(LOGIN_LABELS.fct_crea_cpt)} icon="person-circle-plus" className="">
      <p>{t('admin_connexion_demande_compte_explain')}</p>
      <Switch isStrong {...field('fct_crea_cpt')} />
      {values.fct_crea_cpt && (
        <>
          <p className="text-danger">
            <b>{t('admin_avertissement')}</b> {t('admin_connexion_demande_compte_mail')}
          </p>
          <SelectField columns={HALF} {...field('fct_crea_cpt_login')} choices={[...LOGIN_FORMATS, t('admin_connexion_format_email')].map((format, index) => [index + 1, format])} />
          <SelectField
            columns={HALF}
            {...field('fct_crea_cpt_statut')}
            choices={[
              [1, t('statut_visitor')],
              [2, t('statut_user')],
            ]}
          />
          <Switch isStrong {...field('fct_crea_cpt_captcha')} />
        </>
      )}
    </Card>
  );
}

function PasswordResetCard({ form: { field, values, context } }: { form: Form }) {
  const { t } = useI18n();
  return (
    <Card title={t('reinit_mdp_titre')} icon="key" className="">
      <p>{t('reinit_mdp_admin_explain')}</p>
      <Switch isStrong {...field('fct_reinit_mdp')} />
      {values.fct_reinit_mdp && (
        <>
          {!context.mailEnabled && <MailWarning />}
          {!context.hasSiteUrl && (
            <p className="text-danger">
              <b>{t('reinit_mdp_admin_avert_url')}</b>
            </p>
          )}
          <p>{t(context.uniqueEmails ? 'reinit_mdp_admin_mode_email' : 'reinit_mdp_admin_mode_login')}</p>
          <p>
            <Link to={adminUrl('admin_mails')}>{t('reinit_mdp_admin_modele')}</Link>
          </p>
          <NumberField columns={HALF} min={5} max={1440} {...field('fct_reinit_mdp_duree')} />
          <Switch isStrong {...field('fct_reinit_mdp_captcha')} />
        </>
      )}
    </Card>
  );
}

function TwoFactorCard({ form: { field, context } }: { form: Form }) {
  const { t } = useI18n();
  return (
    <Card title={t('double_auth_titre')} icon="shield-alt" className="">
      <p>{t('double_auth_admin_explication')}</p>
      {!context.mailEnabled && <MailWarning />}
      <SelectField columns={HALF} {...field('double_auth')} choices={[0, 1, 2, 3].map((mode) => [mode, t(`double_auth_admin_mode_${mode}`)])} />
      <NumberField columns={HALF} min={0} max={365} {...field('double_auth_confiance')} />
    </Card>
  );
}

function MailWarning() {
  const { t } = useI18n();
  return (
    <p className="text-danger">
      <b>{t('reinit_mdp_admin_avert_mail')}</b> - <Link to={adminUrl('admin_mail_serveur')}>{t('reinit_mdp_admin_config_mail')}</Link>
    </p>
  );
}
