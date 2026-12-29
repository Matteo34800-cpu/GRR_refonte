import { useMutation, useQuery } from '@tanstack/react-query';
import { useState, type SubmitEvent } from 'react';
import { Link, useSearchParams } from 'react-router';

import { api, ApiError } from '../../shared/api/client';
import { useI18n } from '../../shared/i18n/i18n';
import { ErrorMessage } from '../../shared/ui/ErrorMessage';
import { SuccessMessage } from '../../shared/ui/SuccessMessage';
import { openPage, safeReturnPath, signInWithCode } from './session';

interface CodeRequest {
  /** En partie masquée. */
  email: string;
  codeLength: number;
  validityMinutes: number;
  /** 0 : le code est demandé à chaque connexion. */
  trustDays: number;
}

/** Saisie du code reçu par mail, entre le mot de passe et l'ouverture de la session. */
export function TwoFactorPage() {
  const { t } = useI18n();
  const [query] = useSearchParams();
  const [code, setCode] = useState('');
  const [trustDevice, setTrustDevice] = useState(false);
  const { data: request, error } = useQuery({ queryKey: ['login-code'], queryFn: () => api.get<CodeRequest>('/login/code'), retry: false });
  const sending = useMutation({ mutationFn: () => signInWithCode(code, trustDevice), onSuccess: () => openPage(safeReturnPath(query.get('url'))) });
  const resending = useMutation({ mutationFn: () => api.post<void>('/login/code/resend') });
  const problem = error ?? sending.error ?? resending.error;
  const isOver = problem instanceof ApiError && problem.status === 410;

  function submit(event: SubmitEvent) {
    event.preventDefault();
    resending.reset();
    sending.mutate();
  }

  return (
    <div id="page-resa" className="col-lg-12 col-md-12 col-xs-12">
      <div className="container" style={{ maxWidth: 640 }}>
        <h2>{t('double_auth_titre')}</h2>
        {problem && <ErrorMessage error={problem} />}
        {resending.isSuccess && !problem && <SuccessMessage>{t('double_auth_renvoye')}</SuccessMessage>}
        {isOver && (
          <Link className="btn btn-primary" to="/login" reloadDocument>
            {t('reinit_mdp_retour_login')}
          </Link>
        )}
        {request && !isOver && (
          <form autoComplete="off" onSubmit={submit}>
            <p>{t('double_auth_explication_mail', { '%nb%': request.codeLength, '%email%': request.email, '%duree%': request.validityMinutes })}</p>
            <div className="form-group mb-3">
              <label htmlFor="code">{t('double_auth_code')}</label>
              <CodeInput value={code} onChange={setCode} />
            </div>
            {request.trustDays > 0 && (
              <div className="form-group mb-3">
                <label>
                  <input type="checkbox" checked={trustDevice} onChange={(event) => setTrustDevice(event.target.checked)} /> {t('double_auth_confiance', { '%jours%': request.trustDays })}
                </label>
              </div>
            )}
            <button className="btn btn-primary" type="submit" disabled={sending.isPending}>
              {t('double_auth_valider')}
            </button>{' '}
            <button
              className="btn btn-default"
              type="button"
              disabled={resending.isPending}
              onClick={() => {
                sending.reset();
                resending.mutate();
              }}
            >
              {t('double_auth_renvoyer')}
            </button>{' '}
            <Link className="btn btn-secondary" to="/login" reloadDocument>
              {t('reinit_mdp_retour_login')}
            </Link>
          </form>
        )}
      </div>
    </div>
  );
}

/** Le navigateur peut y proposer le code reçu. */
export function CodeInput({ value, maxWidth, onChange }: { value: string; maxWidth?: number; onChange: (value: string) => void }) {
  return (
    <input
      className="form-control"
      style={{ maxWidth }}
      type="text"
      id="code"
      maxLength={20}
      inputMode="numeric"
      autoComplete="one-time-code"
      required
      autoFocus
      value={value}
      onChange={(event) => onChange(event.target.value)}
    />
  );
}
