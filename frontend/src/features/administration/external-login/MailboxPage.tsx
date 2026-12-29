import { useMutation } from '@tanstack/react-query';

import { api } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import { Card } from '../form/Card';
import { NumberField, RadioChoices, SelectField, TextField, type Choices } from '../form/fields';
import { useForm } from '../form/useForm';
import { fieldId, useSettingsForm } from '../settings/useSettingsForm';
import { useToasts } from '../toast';
import { IMPORTED_STATUSES, useStatusChoices } from './statuses';

interface Values {
  imap_statut: string;
  imap_domaine: string;
  imap_adresse: string;
  imap_port: number;
  imap_type: string;
  imap_ssl: string;
  imap_cert: string;
  imap_tls: string;
}

export const MAILBOX_LABELS = {
  imap_domaine: 'nomDomaineImap',
  imap_adresse: 'adresseServeurImap',
  imap_port: 'admin_config_imap_port',
  imap_type: 'admin_config_imap_type',
  imap_ssl: 'SSL',
  imap_cert: 'admin_config_imap_cert',
  imap_tls: 'TLS',
};

const ROW = { columns: [5, 7] as [number, number], isLight: true };

/** Le mot de passe de GRR est celui de la boîte aux lettres. */
export function MailboxPage() {
  const { t } = useI18n();
  const { field, bind, context, submit, isSaving } = useSettingsForm<Values, { canTest: boolean }>('admin_config_imap', MAILBOX_LABELS);
  const statuses: Choices<string> = [...useStatusChoices(IMPORTED_STATUSES), ['no_imap', t('imapDesactiver')]];
  const unspecified = `(${t('non_precise')})`;
  return (
    <div className="row">
      <div className="col-lg-7">
        <form onSubmit={submit}>
          <Card icon="envelope-open-text" title={t('admin_config_imap_pop')} footer={<SubmitButton icon="save" className="btn-primary" label={t('save')} isPending={isSaving} />}>
            <h5>{t('admin_config_imap_statut_defaut')}</h5>
            <p className="text-muted">{t('imapActiverExplain')}</p>
            <RadioChoices id={fieldId('imap_statut')} choices={statuses} {...bind('imap_statut')} />
            <hr />
            <TextField {...field('imap_domaine')} {...ROW} />
            <TextField {...field('imap_adresse')} {...ROW} />
            <NumberField {...field('imap_port')} {...ROW} min={1} max={65535} />
            <SelectField {...field('imap_type')} {...ROW} choices={[['/imap', 'IMAP'], ['/pop3', 'POP3']]} />
            <SelectField {...field('imap_ssl')} {...ROW} choices={[['', t('admin_config_imap_ssl_non')], ['/ssl', t('admin_config_imap_ssl_oui')]]} />
            <SelectField {...field('imap_cert')} {...ROW} choices={[['', unspecified], ['/novalidate-cert', 'novalidate-cert'], ['/validate-cert', 'validate-cert']]} />
            <SelectField {...field('imap_tls')} {...ROW} choices={[['', unspecified], ['/tls', 'tls'], ['/notls', 'notls']]} />
          </Card>
        </form>
      </div>
      <div className="col-lg-5">
        <Remarks />
        {context.canTest && <ConnectionTest />}
      </div>
    </div>
  );
}

function Remarks() {
  const { t } = useI18n();
  return (
    <Card className="card-info card-outline" icon="info-circle" title={t('admin_config_imap_remarques')}>
      <ul className="pl-3">
        {['imapPort', 'imapSPort', 'pop3Port', 'admin_config_imap_pop3s_port'].map((remark) => (
          <li key={remark}>{t(remark)}</li>
        ))}
      </ul>
      <dl className="mb-0">
        {['ssl', 'tls', 'validate-cert', 'novalidate-cert'].map((option) => (
          <div key={option}>
            <dt>{option}</dt>
            <dd>{t(`admin_config_imap_${option.replace('-', '_')}_explain`)}</dd>
          </div>
        ))}
      </dl>
    </Card>
  );
}

function ConnectionTest() {
  const { t } = useI18n();
  const toasts = useToasts();
  const { values, bind } = useForm({ login: '', password: '' });
  const { mutate, isPending, data } = useMutation({
    mutationFn: () => api.post<{ isAccepted: boolean; server: string; error: string | null }>('/admin/mailbox/test', values),
    onError: toasts.failed,
  });
  return (
    <form
      onSubmit={(event) => {
        event.preventDefault();
        mutate();
      }}
    >
      <Card className="card-secondary card-outline" icon="plug" title={t('testConnAnnuaire')} footer={<SubmitButton icon="plug" className="btn-info" label={t('admin_config_imap_tester')} isPending={isPending} />}>
        {data?.isAccepted && (
          <div className="alert alert-success" role="status">
            <i className="fas fa-check" /> {t('admin_config_imap_connexion_reussie')}
          </div>
        )}
        {data && !data.isAccepted && (
          <div className="alert alert-danger mb-3" role="alert">
            <p className="mb-1">
              <i className="fas fa-times" /> {t('admin_config_imap_connexion_echouee')}
            </p>
            <p className="mb-1 small">
              {t('admin_config_imap_chaine_testee')} <code className="text-white">{data.server}</code>
            </p>
            {data.error && (
              <p className="mb-0 small">
                {t('admin_config_imap_erreur')} : {data.error}
              </p>
            )}
          </div>
        )}
        <TextField id="p_imap_login" label={t('login')} {...ROW} autoComplete="off" {...bind('login')} />
        <TextField id="p_imap_password" label={t('pwd')} {...ROW} type="password" autoComplete="new-password" {...bind('password')} />
      </Card>
    </form>
  );
}

function SubmitButton({ icon, className, label, isPending }: { icon: string; className: string; label: string; isPending: boolean }) {
  return (
    <button type="submit" className={`btn ${className}`} disabled={isPending}>
      <i className={`fas fa-${icon}`} /> {label}
    </button>
  );
}
