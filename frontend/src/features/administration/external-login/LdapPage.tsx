import { useSuspenseQuery } from '@tanstack/react-query';
import { useState } from 'react';

import { api } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import { Card } from '../form/Card';
import { RadioChoices, Switch, TextField, type Choices } from '../form/fields';
import { fieldId, useSettingsForm } from '../settings/useSettingsForm';
import { LdapWizard, type LdapAccess } from './LdapWizard';
import { IMPORTED_STATUSES, useStatusChoices } from './statuses';

interface Values {
  ldap_statut: string;
  ConvertLdapUtf8toIso: boolean;
  ActiveModeDiagnostic: boolean;
  ldap_champ_recherche: string;
  ldap_champ_nom: string;
  ldap_champ_prenom: string;
  ldap_champ_email: string;
  se3_liste_groupes_autorises: string;
}

interface Directory {
  access: LdapAccess | null;
  /** Clés de traduction. */
  connectionProblem: string | null;
  pathProblem: string | null;
}

export const LDAP_LABELS = {
  ConvertLdapUtf8toIso: 'admin_config_ldap_utf8',
  ActiveModeDiagnostic: 'admin_config_ldap_diagnostic',
  ldap_champ_recherche: 'admin_config_ldap_champ_recherche',
  ldap_champ_nom: 'last_name',
  ldap_champ_prenom: 'first_name',
  ldap_champ_email: 'mail_user',
  se3_liste_groupes_autorises: 'admin_config_ldap_se3',
};

const ROW = { columns: [5, 7] as [number, number], isLight: true };

/** Annuaire où GRR vérifie les mots de passe et prend le nom des personnes. */
export function LdapPage() {
  const { t } = useI18n();
  const { data } = useSuspenseQuery({ queryKey: ['admin', 'ldap'], queryFn: () => api.get<Directory>('/admin/ldap') });
  const form = useSettingsForm<Values, { isAvailable: boolean }>('admin_config_ldap', LDAP_LABELS);
  const [isConfiguring, setIsConfiguring] = useState(false);

  if (!form.context.isAvailable) {
    return (
      <div className="callout callout-danger">
        <p>
          {t('LDAPinactive')} {t('LDAPimpossible')}
        </p>
      </div>
    );
  }
  if (isConfiguring) {
    return <LdapWizard current={data.access} onClose={() => setIsConfiguring(false)} />;
  }
  return (
    <>
      <div className="callout callout-info">
        <p>{t('LDAPpossible')}</p>
      </div>
      <div className="row">
        <div className="col-lg-7">
          <UsageForm form={form} />
        </div>
        <div className="col-lg-5">
          <Card
            className="card-secondary card-outline"
            icon="plug"
            title={t('admin_config_ldap_config_actuelle')}
            footer={
              <>
                <button type="button" className="btn btn-warning" onClick={() => setIsConfiguring(true)}>
                  <i className="fas fa-cog" /> {t('configureLdap')}
                </button>
                {data.access && <small className="text-muted ml-2">{t('newLdapConfig')}</small>}
              </>
            }
          >
            {data.access ? (
              <CurrentAccess access={data.access} connectionProblem={data.connectionProblem} pathProblem={data.pathProblem} />
            ) : (
              <>
                <p className="mb-1">
                  <strong>{t('accesLdapNonConfigure')}</strong>
                </p>
                <p className="text-muted mb-0">{t('ldapAuthImpossible')}</p>
              </>
            )}
          </Card>
        </div>
      </div>
    </>
  );
}

function UsageForm({ form: { values, field, bind, submit, isSaving } }: { form: ReturnType<typeof useSettingsForm<Values, { isAvailable: boolean }>> }) {
  const { t } = useI18n();
  const isActive = values.ldap_statut !== '';
  const statuses: Choices<string> = [...useStatusChoices(IMPORTED_STATUSES), ['', t('desactiverLDAPauth')]];
  return (
    <form onSubmit={submit}>
      <Card
        icon="sitemap"
        title={t('titreLdap')}
        tools={<span className={`badge badge-${isActive ? 'success' : 'secondary'}`}>{t(isActive ? 'LDAPauthActive' : 'ldapAuthInactive')}</span>}
        footer={
          <button type="submit" className="btn btn-primary" disabled={isSaving}>
            <i className="fas fa-save" /> {t('save')}
          </button>
        }
      >
        <h5>{t('Statut_par_defaut_utilisateurs_importes')}</h5>
        <p className="text-muted">{t('choixStatutDefaut')}</p>
        <RadioChoices id={fieldId('ldap_statut')} choices={statuses} {...bind('ldap_statut')} />
        {isActive && (
          <>
            <hr />
            <Switch {...field('ConvertLdapUtf8toIso')} />
            <Switch {...field('ActiveModeDiagnostic')} className="custom-switch-on-warning" />
            <hr />
            <TextField {...field('ldap_champ_recherche')} {...ROW} required />
            <Help>{t('ldapFieldExpl')}</Help>
            <h6>{t('liaisonsGrrLdap')}</h6>
            <TextField {...field('ldap_champ_nom')} {...ROW} />
            <TextField {...field('ldap_champ_prenom')} {...ROW} />
            <TextField {...field('ldap_champ_email')} {...ROW} />
            <hr />
            <TextField {...field('se3_liste_groupes_autorises')} columns={[12, 12]} />
            <Help>{t('ldapSE3Expl')}</Help>
          </>
        )}
      </Card>
    </form>
  );
}

export function Help({ children }: { children: string }) {
  return (
    <small className="form-text text-muted mt-n2 mb-3" style={{ whiteSpace: 'pre-line' }}>
      {children}
    </small>
  );
}

function CurrentAccess({ access, connectionProblem, pathProblem }: Directory & { access: LdapAccess }) {
  const { t } = useI18n();
  const details = [
    [t('LDAPadresse'), <code key="address">{access.address}</code>],
    [t('admin_config_ldap_port'), access.port],
    [t('ldapPath'), <code key="base">{access.base}</code>],
    [t('filtreLdapSupp'), access.filter ? <code key="filter">{access.filter}</code> : t('admin_config_ldap_non')],
    [t('ldapLogin'), access.login || t('admin_config_ldap_acces_anonyme')],
    [t('admin_config_ldap_tls'), t(access.usesTls ? 'admin_config_ldap_oui' : 'admin_config_ldap_non')],
  ] as const;
  return (
    <>
      <TestResult title={t('admin_config_ldap_test_connexion')} problem={connectionProblem} />
      {!connectionProblem && <TestResult title={t('admin_config_ldap_test_chemin')} problem={pathProblem} />}
      <dl className="row mb-0">
        {details.map(([title, value]) => (
          <div key={title} className="col-12 row">
            <dt className="col-sm-5">{title}</dt>
            <dd className="col-sm-7">{value}</dd>
          </div>
        ))}
      </dl>
    </>
  );
}

function TestResult({ title, problem }: { title: string; problem: string | null }) {
  const { t } = useI18n();
  return (
    <div className={`alert alert-${problem ? 'danger' : 'success'} py-2`}>
      <i className={`fas fa-${problem ? 'times' : 'check'}`} /> {title}
      {problem && ` : ${t(problem)}`}
    </div>
  );
}
