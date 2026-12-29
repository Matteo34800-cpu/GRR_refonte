import type { ReactNode } from 'react';

import { useI18n } from '../../../shared/i18n/i18n';
import { Card } from '../form/Card';
import { FormRow, RadioChoices, SelectField, TextField, type Choices } from '../form/fields';
import type { Binding } from '../form/useForm';
import { fieldId, useSettingsForm, type SettingsForm } from '../settings/useSettingsForm';
import { IMPORTED_STATUSES, useStatusChoices } from './statuses';

interface Values {
  /** Service et statut des nouveaux comptes, comme « cas_visiteur ». Vide : pas de connexion unique. */
  sso_statut: string;
  cas_serveur: string;
  cas_port: string;
  cas_racine: string;
  cas_proxy_server: string;
  cas_proxy_port: string;
  cas_version: string;
  sso_redirection_accueil_grr: boolean;
  sso_ac_corr_profil_statut: boolean;
  cas_nom: string;
  cas_prenom: string;
  cas_language: string;
  cas_code_fonction: string;
  cas_libelle_fonction: string;
  cas_mail: string;
  cacher_lien_deconnecter: boolean;
  sso_IsNotAllowedModify: 'y' | 'n';
  Url_portail_sso: string;
  http_champ_nom: string;
  http_champ_prenom: string;
  http_champ_email: string;
  http_sso_domain: string;
  http_sso_statut_domain: string;
}

type Form = SettingsForm<Values, object>;

export const SSO_LABELS = {
  cas_serveur: 'cas_serveur',
  cas_port: 'cas_port',
  cas_racine: 'cas_racine',
  cas_proxy_server: 'cas_proxy_server',
  cas_proxy_port: 'cas_proxy_port',
  cas_version: 'cas_version',
  sso_redirection_accueil_grr: 'sso_redirection_accueil_grr_text2',
  sso_ac_corr_profil_statut: 'sso_active_correspondance_profil_statut',
  cas_nom: 'last_name',
  cas_prenom: 'first_name',
  cas_language: 'cas_language',
  cas_code_fonction: 'cas_code_fonction',
  cas_libelle_fonction: 'cas_libelle_fonction',
  cas_mail: 'mail_user',
  cacher_lien_deconnecter: 'sso_actif_cacher_lien_deconnecter',
  sso_IsNotAllowedModify: 'sso_IsNotAllowedModify',
  Url_portail_sso: 'Url_portail_sso_explain',
  http_champ_nom: 'name',
  http_champ_prenom: 'first_name',
  http_champ_email: 'mail_user',
  http_sso_domain: 'http_domaine_particulier',
} satisfies Partial<Record<keyof Values, string>>;

const HALF: [number, number] = [6, 6];
const CAS_VERSIONS = ['CAS_VERSION_1_0', 'CAS_VERSION_2_0', 'CAS_VERSION_3_0', 'SAML_VERSION_1_1'].map((version) => [version, version] as const);

/** Connexion unique : un autre site, ou le serveur web, reconnaît les personnes à la place de GRR. */
export function SingleSignOnPage() {
  const { t } = useI18n();
  const form = useSettingsForm<Values>('admin_config_sso', SSO_LABELS);
  const { field, change } = form;
  const [service] = form.values.sso_statut.split('_');
  const services: Choices<string> = [
    ['', ''],
    ['cas', t('config_cas_title')],
    ['lemon', t('config_lemon_title')],
    ['http', t('config_http_title')],
  ];
  return (
    <form onSubmit={form.submit}>
      <Card className="card-danger" title={t('admin_config_sso')}>
        <div className="form-group row col-sm-12">
          <input type="radio" id="label_1a" checked={service === ''} onChange={() => change({ sso_statut: '' })} />
          &nbsp;<label htmlFor="label_1a">{t('Ne_pas_activer_Service_sso')}</label>
        </div>
        <TextField {...field('cas_serveur')} columns={HALF} />
        <TextField {...field('cas_port')} columns={HALF} inputMode="numeric" />
        <TextField {...field('cas_racine')} columns={HALF} />
        <p>{t('cas_proxy_explain')}</p>
        <TextField {...field('cas_proxy_server')} columns={HALF} />
        <TextField {...field('cas_proxy_port')} columns={HALF} inputMode="numeric" />
        <SelectField id="environnement_sso" label={t('sso_environnement')} columns={HALF} choices={services} value={service ?? ''} onChange={(chosen) => change({ sso_statut: chosen && `${chosen}_visiteur` })} />
        {service && <OtherSettings form={form} />}
      </Card>
      {service === 'cas' && <CasCard form={form} />}
      {service === 'lemon' && (
        <Card className="card-danger" title={t('config_lemon_title')}>
          <p>{t('lemon_SSO_explain')}</p>
          <ImportedStatus form={form} service="lemon" explanation={t('choix_statut_lemon_SSO')} />
        </Card>
      )}
      {service === 'http' && <HttpCard form={form} />}
      <Card className="card-warning" title={t('config_cas_attributs')}>
        {(['cas_nom', 'cas_prenom', 'cas_language', 'cas_code_fonction', 'cas_libelle_fonction', 'cas_mail'] as const).map((name) => (
          <TextField key={name} {...field(name)} columns={HALF} />
        ))}
      </Card>
      <div className="text-center">
        <button type="submit" className="btn btn-primary btn-md" disabled={form.isSaving}>
          <i className="fas fa-save" /> {t('save')}
        </button>
      </div>
    </form>
  );
}

function OtherSettings({ form: { field, bind } }: { form: Form }) {
  const { t } = useI18n();
  const isProtected = bind('sso_IsNotAllowedModify');
  return (
    <>
      <br />
      <hr />
      <h3>{t('autres_parametres_sso')}</h3>
      <CheckboxRow {...field('cacher_lien_deconnecter')} columns={[8, 4]} />
      <CheckboxRow {...field('sso_IsNotAllowedModify')} columns={[8, 4]} value={isProtected.value === 'y'} onChange={(checked) => isProtected.onChange(checked ? 'y' : 'n')} />
      <TextField {...field('Url_portail_sso')} columns={[8, 4]} />
    </>
  );
}

function CasCard({ form }: { form: Form }) {
  const { t } = useI18n();
  const { field } = form;
  return (
    <Card className="card-danger" title={t('config_cas_title')}>
      <p>{t('CAS_SSO_explain')}</p>
      <SelectField {...field('cas_version')} columns={HALF} choices={CAS_VERSIONS} />
      <hr />
      <ImportedStatus form={form} service="cas" explanation={t('choix_statut_CAS_SSO')} />
      <hr />
      <p>{t('sso_redirection_accueil_grr_text1')}</p>
      <CheckboxRow {...field('sso_redirection_accueil_grr')} columns={[11, 1]} />
      <p>{t('sso_active_correspondance_profil_statut_text')}</p>
      <CheckboxRow {...field('sso_ac_corr_profil_statut')} columns={[11, 1]} />
    </Card>
  );
}

function HttpCard({ form }: { form: Form }) {
  const { t } = useI18n();
  const { field, bind } = form;
  const statuses = useStatusChoices(IMPORTED_STATUSES);
  return (
    <Card className="card-danger" title={t('config_http_title')}>
      <p>{t('http_SSO_explain')}</p>
      <hr />
      <ImportedStatus form={form} service="http" explanation={t('choix_statut_http_SSO')} />
      <p>{t('explain_champs_recherche')}</p>
      <TextField {...field('http_champ_nom')} columns={HALF} />
      <TextField {...field('http_champ_prenom')} columns={HALF} />
      <TextField {...field('http_champ_email')} columns={HALF} />
      <hr />
      <h4>{t('Statut_pour_domaine_particulier')}</h4>
      <p>{t('http_explain_statut_domaine')}</p>
      <TextField {...field('http_sso_domain')} columns={HALF} />
      <p>{t('statut')}</p>
      <RadioChoices id={fieldId('http_sso_statut_domain')} choices={statuses} {...bind('http_sso_statut_domain')} />
    </Card>
  );
}

function ImportedStatus({ form, service, explanation }: { form: Form; service: string; explanation: string }) {
  const { t } = useI18n();
  const statuses = useStatusChoices(IMPORTED_STATUSES).map(([status, name]) => [`${service}_${status}`, name] as const);
  return (
    <>
      <h4>{t('Statut_par_defaut_utilisateurs_importes')}</h4>
      <p>{explanation}</p>
      <RadioChoices id={fieldId('sso_statut')} choices={statuses} {...form.bind('sso_statut')} />
    </>
  );
}

function CheckboxRow({ id, label, columns, value, onChange }: { id: string; label: ReactNode; columns: [number, number] } & Binding<boolean>) {
  return (
    <FormRow id={id} label={label} columns={columns}>
      <input type="checkbox" id={id} checked={value} onChange={(event) => onChange(event.target.checked)} />
    </FormRow>
  );
}
