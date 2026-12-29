import { useState, type ComponentProps, type ReactNode } from 'react';

import { useConfig } from '../../../shared/api/config';
import { formatDateTime } from '../../../shared/date';
import { useI18n } from '../../../shared/i18n/i18n';
import { HtmlEditor } from '../../../shared/ui/html-editor/HtmlEditor';
import { TagSelect } from '../../../shared/ui/TagSelect';
import { Card } from '../form/Card';
import { FormRow, RadioChoices, Select, Switch, TextField } from '../form/fields';
import { ImageField, uploadImage } from './ImageField';
import { SettingsLayout } from './SettingsLayout';
import { SyncButton } from './SyncButton';
import { useSettingsForm, type SettingsForm } from './useSettingsForm';

interface Values {
  authentification_obli: boolean;
  redirection_https: boolean;
  iframe_sites_autorises: string;
  company: string;
  grr_url: string;
  use_grr_url: boolean;
  webmaster_name: string;
  webmaster_email: string;
  technical_support_email: string;
  fuseau_horaire: string;
  message_accueil: string;
  langues_dispo: string[];
  default_css: string;
  default_language: string;
  envoyer_email_avec_formulaire: boolean;
}

interface Context {
  locales: string[];
  themes: { id: string; name: string }[];
  timezones: string[];
  phpTimezone: string;
  now: string;
}

export const GENERAL_LABELS = {
  authentification_obli: 'authentification_obli1',
  redirection_https: 'redirection_https',
  iframe_sites_autorises: 'iframe_sites',
  company: 'company',
  grr_url: 'grr_url',
  use_grr_url: 'grr_url_explain',
  webmaster_name: 'webmaster_name',
  webmaster_email: 'webmaster_email',
  technical_support_email: 'technical_support_email',
  fuseau_horaire: 'fuseau_horaire',
  message_accueil: 'message_perso',
  langues_dispo: 'admin_generale_langues_dispo',
  default_css: 'explain_css',
  default_language: 'choose_language',
  envoyer_email_avec_formulaire: 'configuration_liens_adresses',
};

const EVERY_SITE = '*';

export function GeneralSettingsPage() {
  const { t } = useI18n();
  const { logo } = useConfig();
  const [file, setFile] = useState<File | null>(null);
  const form = useSettingsForm<Values, Context>('admin_page_generale', GENERAL_LABELS, { alsoSave: () => uploadImage('logo', file).then(() => setFile(null)) });
  const { field, values } = form;
  const { label: emailLabel, ...emailField } = field('envoyer_email_avec_formulaire');
  return (
    <SettingsLayout form={form}>
      <Card title={t('admin_config2')} icon="lock" className="">
        <Switch isStrong className="custom-switch-off-warning custom-switch-on-success" {...field('authentification_obli')} />
        <p>
          <i>{t('authentification_obli0')}</i>
        </p>
        <Switch isStrong className="custom-switch-off-warning custom-switch-on-warning" {...field('redirection_https')} />
        <i className="text-danger">{t('admin_generale_https_avertissement')}</i>
        <hr />
        <TextField {...field('iframe_sites_autorises')} />
        <i>{t('iframe_sites_explain')}</i>
        {values.iframe_sites_autorises === EVERY_SITE && (
          <p className="text-danger">
            <b>{t('iframe_sites_tous')}</b>
          </p>
        )}
      </Card>
      <Card title={t('admin_config')} icon="cogs" className="">
        <TextField {...field('company')} />
        <TextField required {...field('grr_url')} />
        <Switch isStrong {...field('use_grr_url')} />
        <TextField {...field('webmaster_name')} />
        <TextField {...field('webmaster_email')} />
        <TextField {...field('technical_support_email')} />
        <TimezoneField form={form} />
        <i>{t('plusieurs_adresses_separees_points_virgules')}</i>
      </Card>
      <Card title={t('admin_config6')} icon="brush" className="">
        <ImageField image="logo" label={t('logo_msg')} url={logo} file={file} onChange={setFile} />
        <hr />
        <h5>{t('message_perso')}</h5>
        <p>{t('message_perso_explain')}</p>
        <HtmlEditor {...field('message_accueil')} />
        <hr />
        <FormRow id="p_langues_dispo" label={t('admin_generale_langues_dispo')}>
          <TagSelect {...field('langues_dispo')} options={form.context.locales.map((code) => ({ value: code, label: t(`langue_${code}`) }))} />
        </FormRow>
        <hr />
        <h5>{t('default_parameter_values_title')}</h5>
        <p>{t('explain_default_parameter')}</p>
        <DefaultPreference
          {...field('default_css')}
          choices={form.context.themes.map(({ id, name }) => [id, name])}
          sync={<SyncButton preference="theme" question="Confirmer la synchronisation du thème avec tout les utilisateurs ?" />}
        />
        <DefaultPreference
          {...field('default_language')}
          choices={form.context.locales.map((code) => [code, t(`langue_${code}`)])}
          sync={<SyncButton preference="locale" question="Confirmer la synchronisation de la langue avec tout les utilisateurs ?" />}
        />
        <hr />
        <h5>{emailLabel}</h5>
        <RadioChoices
          {...emailField}
          choices={[
            [true, t('envoyer_email_avec_formulaire_oui')],
            [false, t('envoyer_email_avec_formulaire_non')],
          ]}
        />
        <hr />
        <p>
          <small>{t('adapter_fichiers_langue_explain')}</small>
        </p>
      </Card>
    </SettingsLayout>
  );
}

function TimezoneField({ form: { context, field } }: { form: SettingsForm<Values, Context> }) {
  const { t } = useI18n();
  const { id, label, value, onChange } = field('fuseau_horaire');
  // « Europe/Paris » est rangé sous « Europe »
  const regionOf = (timezone: string) => timezone.split('/')[0];
  const regions = [...new Set(context.timezones.map(regionOf))];
  return (
    <FormRow id={id} label={label}>
      <select id={id} className="form-control" value={value} onChange={(event) => onChange(event.target.value)}>
        <option value="">
          {t('fuseau_horaire_config')} ({context.phpTimezone})
        </option>
        {regions.map((region) => (
          <optgroup key={region} label={region}>
            {context.timezones.filter((timezone) => regionOf(timezone) === region).map((timezone) => (
              <option key={timezone}>{timezone}</option>
            ))}
          </optgroup>
        ))}
      </select>
      <small className="form-text text-muted">
        {t('fuseau_horaire_aide')} {formatDateTime(context.now)}
      </small>
    </FormRow>
  );
}

function DefaultPreference({ id, label, sync, ...select }: { id: string; label: string; sync: ReactNode } & ComponentProps<typeof Select<string>>) {
  return (
    <div className="form-group row">
      <label className="col-sm-6 col-xl-4" htmlFor={id}>
        {label}
      </label>
      <div className="col-sm-5 col-xl-3">
        <Select id={id} {...select} />
      </div>
      <div className="col-sm-1">{sync}</div>
    </div>
  );
}
