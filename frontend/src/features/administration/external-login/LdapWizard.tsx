import { useMutation, useQueryClient } from '@tanstack/react-query';
import { useState, type FormEvent, type ReactNode } from 'react';

import { api } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import { Card } from '../form/Card';
import { NumberField, RadioChoices, Switch, TextField, type Choices } from '../form/fields';
import { SecretField } from '../form/SecretField';
import { useForm, type Form } from '../form/useForm';
import { useToasts } from '../toast';
import { Help } from './LdapPage';

export interface LdapAccess {
  address: string;
  port: number;
  login: string;
  /** Nul pour garder celui déjà enregistré. */
  password: string | null;
  hasPassword: boolean;
  usesTls: boolean;
  base: string;
  filter: string;
}

const NEW_ACCESS: LdapAccess = { address: 'ldap://localhost', port: 389, login: '', password: null, hasPassword: false, usesTls: false, base: '', filter: '' };

type Step = { name: 'connection' } | { name: 'failure'; reason: string } | { name: 'path'; paths: string[] } | { name: 'saved'; problems: string[] };

/** Configuration de l'annuaire en trois étapes : la connexion, le chemin, puis l'enregistrement. */
export function LdapWizard({ current, onClose }: { current: LdapAccess | null; onClose: () => void }) {
  const queryClient = useQueryClient();
  const toasts = useToasts();
  const form = useForm(current ?? NEW_ACCESS);
  const [step, setStep] = useState<Step>({ name: 'connection' });
  const connect = useMutation({
    mutationFn: () => api.post<{ paths: string[] }>('/admin/ldap/paths', form.values),
    onSuccess: ({ paths }) => setStep({ name: 'path', paths }),
    onError: ({ message }) => setStep({ name: 'failure', reason: message }),
  });
  const save = useMutation({
    mutationFn: (path: Pick<LdapAccess, 'base' | 'filter'>) => api.put<{ problems: string[] }>('/admin/ldap', { ...form.values, ...path }),
    onSuccess: ({ problems }) => setStep({ name: 'saved', problems }),
    onError: toasts.failed,
  });
  const goBack = () => setStep({ name: 'connection' });

  switch (step.name) {
    case 'connection':
      return <ConnectionStep form={form} isPending={connect.isPending} onSubmit={() => connect.mutate()} onCancel={onClose} />;
    case 'failure':
      return <FailureStep access={form.values} reason={step.reason} onBack={goBack} />;
    case 'path':
      return <PathStep access={form.values} paths={step.paths} isPending={save.isPending} onSubmit={(path) => save.mutate(path)} onBack={goBack} />;
    case 'saved':
      return (
        <SavedStep
          problems={step.problems}
          onClose={() => {
            void queryClient.invalidateQueries({ queryKey: ['admin', 'ldap'] });
            onClose();
          }}
        />
      );
  }
}

function StepCard({ number, icon, title, color = 'primary', footer, children }: { number: number; icon: string; title: string; color?: string; footer: ReactNode; children: ReactNode }) {
  const { t } = useI18n();
  return (
    <Card
      className={`card-${color} card-outline`}
      icon={icon}
      title={title}
      tools={
        <span className={`badge badge-${color}`}>
          {t('admin_config_ldap_etape')} {number} / 3
        </span>
      }
      footer={footer}
    >
      {children}
    </Card>
  );
}

const prevented = (action: () => void) => (event: FormEvent) => {
  event.preventDefault();
  action();
};

function ConnectionStep({ form: { values, bind }, isPending, onSubmit, onCancel }: { form: Form<LdapAccess>; isPending: boolean; onSubmit: () => void; onCancel: () => void }) {
  const { t } = useI18n();
  const row = { columns: [4, 8] as [number, number], isLight: true };
  return (
    <form onSubmit={prevented(onSubmit)}>
      <StepCard
        number={1}
        icon="plug"
        title={t('ldapConnInfo')}
        footer={
          <>
            <button type="button" className="btn btn-default" onClick={onCancel}>
              {t('cancel')}
            </button>
            <button type="submit" className="btn btn-primary float-right" disabled={isPending}>
              {t('next')} <i className="fas fa-arrow-right" />
            </button>
          </>
        }
      >
        <TextField id="p_adresse" label={t('LDAPadresse')} {...row} required {...bind('address')} />
        <Help>{t('dirURIexpl')}</Help>
        <NumberField id="p_port" label={t('admin_config_ldap_port')} {...row} min={1} max={65535} required {...bind('port')} />
        <Help>{t('dirURIPortExpl')}</Help>
        <hr />
        <p className="text-muted">{t('typeAccesExpl')}</p>
        <TextField id="p_login_ldap" label={t('login')} {...row} autoComplete="off" {...bind('login')} />
        <SecretField id="p_pwd_ldap" label={t('pwd')} columns={row.columns} hasStored={values.hasPassword} {...bind('password')} />
        <Help>{t('ldapPwdWarning')}</Help>
        <Switch id="p_use_tls" label={t('admin_config_ldap_tls')} {...bind('usesTls')} />
        <div className="callout callout-warning mb-0">
          <p className="mb-0">{t('saveInfosLDAPWarning2')}</p>
        </div>
      </StepCard>
    </form>
  );
}

function FailureStep({ access, reason, onBack }: { access: LdapAccess; reason: string; onBack: () => void }) {
  const { t } = useI18n();
  return (
    <StepCard
      number={2}
      color="danger"
      icon="times-circle text-danger"
      title={t('ldapConnFailed')}
      footer={
        <button type="button" className="btn btn-danger" onClick={onBack}>
          <i className="fas fa-arrow-left" /> {t('back')}
        </button>
      }
    >
      <p role="alert">
        <strong>{t(reason)}</strong>
      </p>
      <p className="text-muted mb-0">{t('admin_config_ldap_verifier')}</p>
      <p className="text-muted small mb-0">
        <code>
          {access.address}:{access.port}
        </code>
        {access.login && ` - ${access.login}`}
        {access.usesTls && ' - TLS'}
      </p>
    </StepCard>
  );
}

const OTHER = '';

function PathStep({ access, paths, isPending, onSubmit, onBack }: { access: LdapAccess; paths: string[]; isPending: boolean; onSubmit: (path: Pick<LdapAccess, 'base' | 'filter'>) => void; onBack: () => void }) {
  const { t } = useI18n();
  const isKnown = paths.includes(access.base);
  const { values, bind, change } = useForm({ base: isKnown ? access.base : access.base ? OTHER : (paths[0] ?? OTHER), otherBase: isKnown ? '' : access.base, filter: access.filter });
  const choices: Choices<string> = [...paths.map((path) => [path, path] as const), [OTHER, t('admin_config_ldap_autre_chemin')]];
  return (
    <form onSubmit={prevented(() => onSubmit({ base: values.base || values.otherBase, filter: values.filter }))}>
      <StepCard
        number={2}
        icon="folder-open"
        title={t('ldapPath')}
        footer={
          <>
            <button type="button" className="btn btn-default" onClick={onBack}>
              <i className="fas fa-arrow-left" /> {t('back')}
            </button>
            <button type="submit" className="btn btn-success float-right" disabled={isPending}>
              <i className="fas fa-save" /> {t('admin_config_ldap_enregistrer')}
            </button>
          </>
        }
      >
        <div className="alert alert-success py-2">
          <i className="fas fa-check" /> {t('ldapConnectSuccess')} <code className="text-white">{access.address}</code>
        </div>
        {paths.length > 0 && <p>{t('admin_config_ldap_choix_chemin')}</p>}
        <RadioChoices id="p_base_ldap" choices={choices} {...bind('base')} />
        <input
          type="text"
          className="form-control mt-1 mb-3"
          id="p_base_ldap_autre"
          placeholder="dc=exemple,dc=fr"
          aria-label={t('admin_config_ldap_autre_chemin')}
          value={values.otherBase}
          onFocus={() => change({ base: OTHER })}
          onChange={(event) => change({ base: OTHER, otherBase: event.target.value })}
        />
        <TextField id="p_ldap_filter" label={t('ldapAddFilter')} columns={[5, 7]} isLight {...bind('filter')} />
      </StepCard>
    </form>
  );
}

function SavedStep({ problems, onClose }: { problems: string[]; onClose: () => void }) {
  const { t } = useI18n();
  return (
    <StepCard
      number={3}
      color="success"
      icon="save"
      title={t('admin_config_ldap_enregistrement')}
      footer={
        <button type="button" className="btn btn-success float-right" onClick={onClose}>
          {t('admin_config_ldap_terminer')}
        </button>
      }
    >
      {problems.map((problem) => (
        <div key={problem} className="alert alert-warning">
          <i className="fas fa-exclamation-triangle" /> {t(problem)}
        </div>
      ))}
      <p className="mb-0" role="status">
        <i className="fas fa-check text-success" /> {t('message_records')}
      </p>
    </StepCard>
  );
}
