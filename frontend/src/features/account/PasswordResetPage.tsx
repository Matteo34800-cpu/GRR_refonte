import { useMutation, useQuery } from '@tanstack/react-query';
import { useState, type ReactNode, type SubmitEvent } from 'react';
import { Link, useSearchParams } from 'react-router';

import { api } from '../../shared/api/client';
import { useI18n } from '../../shared/i18n/i18n';
import { PasswordChecklist } from '../../shared/password/PasswordChecklist';
import type { PasswordRules } from '../../shared/password/rules';
import { CaptchaField } from '../../shared/ui/CaptchaField';
import { ErrorMessage } from '../../shared/ui/ErrorMessage';

interface PasswordResetForm {
  findsByEmail: boolean;
  needsCaptcha: boolean;
  validityMinutes: number;
  passwordRules: PasswordRules;
}

/** Mot de passe oublié : demande d'un lien puis, une fois ce lien ouvert, choix du nouveau mot de passe. */
export function PasswordResetPage() {
  const { t } = useI18n();
  const [query] = useSearchParams();
  const token = query.get('token');
  const { data: form, error } = useQuery({ queryKey: ['password-reset'], queryFn: () => api.get<PasswordResetForm>('/password-reset') });
  return (
    <div id="page-resa" className="col col-lg-12 col-md-12 col-xs-12">
      {/* Le jeton est un secret : il ne doit pas partir vers un autre site */}
      <meta name="referrer" content="no-referrer" />
      <div className="container" style={{ maxWidth: 640 }}>
        <h2>{t('reinit_mdp_titre')}</h2>
        {error && <ErrorMessage error={error} />}
        {form && (token ? <NewPassword token={token} form={form} /> : <LinkRequest form={form} />)}
      </div>
    </div>
  );
}

function LinkRequest({ form: { findsByEmail, needsCaptcha, validityMinutes } }: { form: PasswordResetForm }) {
  const { t, locale } = useI18n();
  const [loginOrEmail, setLoginOrEmail] = useState('');
  const [captcha, setCaptcha] = useState('');
  const [attempt, setAttempt] = useState(0);
  const sending = useMutation({
    mutationFn: () => api.post<void>('/password-reset', { loginOrEmail, captcha, locale }),
    onError: () => {
      setCaptcha('');
      setAttempt(attempt + 1);
    },
  });

  if (sending.isSuccess) {
    return <Done>{t('reinit_mdp_demande_ok', { '%duree%': validityMinutes })}</Done>;
  }
  return (
    <form
      autoComplete="off"
      onSubmit={(event: SubmitEvent) => {
        event.preventDefault();
        sending.mutate();
      }}
    >
      {sending.error && <ErrorMessage error={sending.error} />}
      <p>{t(findsByEmail ? 'reinit_mdp_explain_login_email' : 'reinit_mdp_explain_login')}</p>
      <div className="form-group mb-3">
        <label htmlFor="identifiant">{t(findsByEmail ? 'reinit_mdp_identifiant_email' : 'reinit_mdp_identifiant')}</label>
        <input
          className="form-control"
          type="text"
          id="identifiant"
          maxLength={190}
          required
          autoFocus
          value={loginOrEmail}
          onChange={(event) => setLoginOrEmail(event.target.value)}
        />
      </div>
      {needsCaptcha && (
        <div className="form-group mb-3">
          <CaptchaField key={attempt} className="form-control" value={captcha} onChange={setCaptcha} />
        </div>
      )}
      <input className="btn btn-primary" type="submit" value={t('reinit_mdp_envoyer')} disabled={sending.isPending} />{' '}
      <Link className="btn btn-secondary" to="/login" reloadDocument>
        {t('reinit_mdp_retour_login')}
      </Link>
    </form>
  );
}

function NewPassword({ token, form }: { token: string; form: PasswordResetForm }) {
  const { t } = useI18n();
  const [password, setPassword] = useState('');
  const [confirmation, setConfirmation] = useState('');
  const account = useQuery({ queryKey: ['password-reset', token], queryFn: () => api.post<{ login: string }>('/password-reset/account', { token }), retry: false });
  const saving = useMutation({ mutationFn: () => api.post<void>('/password-reset/password', { token, password }) });
  const areDifferent = confirmation !== '' && password !== confirmation;

  if (saving.isSuccess) {
    return <Done>{t('reinit_mdp_ok')}</Done>;
  }
  if (!account.data) {
    return (
      account.error && (
        <>
          <ErrorMessage error={account.error} />
          <LinkRequest form={form} />
        </>
      )
    );
  }
  return (
    <form
      autoComplete="off"
      onSubmit={(event: SubmitEvent) => {
        event.preventDefault();
        saving.mutate();
      }}
    >
      {saving.error && <ErrorMessage error={saving.error} />}
      <p>
        {t('login')}
        {t('deux_points')}
        <b>{account.data.login}</b>
      </p>
      <div className="form-group mb-3">
        <label htmlFor="mdp1">{t('reinit_mdp_nouveau')}</label>
        <input className="form-control" type="password" id="mdp1" autoComplete="new-password" required autoFocus value={password} onChange={(event) => setPassword(event.target.value)} />
      </div>
      <div className="form-group mb-3">
        <label htmlFor="mdp2">{t('reinit_mdp_confirmation')}</label>
        <input className="form-control" type="password" id="mdp2" autoComplete="new-password" required value={confirmation} onChange={(event) => setConfirmation(event.target.value)} />
      </div>
      <PasswordChecklist rules={form.passwordRules} password={password} confirmation={confirmation} />
      <input className="btn btn-primary" type="submit" value={t('reinit_mdp_valider')} disabled={areDifferent || saving.isPending} />
    </form>
  );
}

function Done({ children }: { children: ReactNode }) {
  const { t } = useI18n();
  return (
    <>
      <div className="alert alert-success" role="status">
        {children}
      </div>
      <Link className="btn btn-primary" to="/login" reloadDocument>
        {t('reinit_mdp_retour_login')}
      </Link>
    </>
  );
}
