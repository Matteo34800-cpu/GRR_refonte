import { useState } from 'react';

import { ApiError } from '../../shared/api/client';
import { useForm } from '../administration/form/useForm';
import { useInstall, type Connection, type Installation, type NewSite, type Server } from './api';
import { Choice, Field, Message, Refusal, StepForm } from './fields';
import { browserTimezone, DBMS, groupTimezones } from './model';
import { useTexts } from './texts';

const WEAK_PASSWORD = 'mdp_erreur';

interface Props {
  installation: Installation;
  server: Server;
  connection: Connection;
  onNext: () => void;
}

/** Le nouveau GRR et son premier administrateur. */
export function SiteStep({ installation, server, connection, onNext }: Props) {
  const t = useTexts();
  const { values, bind } = useForm<NewSite>({
    company: '',
    url: `${window.location.origin}/`,
    webmasterEmail: '',
    supportEmail: '',
    locale: installation.locale,
    timezone: browserTimezone(server.timezones),
    email: '',
    password: '',
  });
  const [confirmation, setConfirmation] = useState('');
  const [isMismatch, setIsMismatch] = useState(false);
  const install = useInstall();

  const submit = () => {
    setIsMismatch(confirmation !== values.password);
    if (confirmation === values.password) {
      install.mutate({ connection, site: values }, { onSuccess: onNext });
    }
  };

  return (
    <>
      <Outcome error={isMismatch ? new ApiError(422, WEAK_PASSWORD) : install.error} />
      <StepForm title={t('etape3_titre')} isPending={install.isPending} onSubmit={submit}>
        <h4>{t('grr_titre')}</h4>
        <p>{t('grr_modifiable')}</p>
        <Field id="company" label={t('nom_grr')} {...bind('company')} />
        <Field id="grr_url" label={t('url_grr')} {...bind('url')} />
        <Field id="webmaster_email" label={t('email_webmaster')} type="email" {...bind('webmasterEmail')} />
        <Field id="technical_support_email" label={t('email_support')} type="email" {...bind('supportEmail')} />
        <Choice id="langue_grr" label={t('langue_grr')} help={t('langue_grr_aide')} {...bind('locale')}>
          {installation.locales.map(({ code, name }) => (
            <option key={code} value={code} lang={code.slice(0, 2)}>
              {name}
            </option>
          ))}
        </Choice>
        <Choice id="fuseau_horaire" label={t('fuseau_horaire')} help={t('fuseau_horaire_aide')} {...bind('timezone')}>
          <option value="">{t('fuseau_serveur', { '%fuseau%': server.timezone })}</option>
          {groupTimezones(server.timezones).map(([region, timezones]) => (
            <optgroup key={region} label={region}>
              {timezones.map((timezone) => (
                <option key={timezone}>{timezone}</option>
              ))}
            </optgroup>
          ))}
        </Choice>

        <h4 className="mt-4">{t('compte_titre')}</h4>
        <p>{t('compte_admin')}</p>
        <Field id="identifiant" label={t('identifiant')} disabled value="ADMINISTRATEUR" onChange={() => undefined} />
        <Field id="mdp1" label={t('mdp')} help={t('mdp_aide')} type="password" required autoComplete="new-password" {...bind('password')} />
        <Field id="mdp2" label={t('mdp_confirmer')} type="password" required autoComplete="new-password" value={confirmation} onChange={setConfirmation} />
        <Field id="email" label={t('email')} type="email" {...bind('email')} />
      </StepForm>
    </>
  );
}

function Outcome({ error }: { error: Error | null }) {
  const t = useTexts();
  if (!error) {
    return (
      <Message type="success" title={t('selection_titre')}>
        {t('base_valide')}
      </Message>
    );
  }
  const titles: Record<string, string> = { [WEAK_PASSWORD]: t('mdp_titre'), droits_ecriture: t('droits_titre', DBMS) };
  return <Refusal title={titles[error.message] ?? t('selection_titre')} error={error} />;
}
