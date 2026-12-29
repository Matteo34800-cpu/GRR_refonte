import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useState, type SubmitEvent } from 'react';

import { api } from '../../shared/api/client';
import { formatDateTime } from '../../shared/date';
import { useI18n } from '../../shared/i18n/i18n';
import { ErrorMessage } from '../../shared/ui/ErrorMessage';
import { SuccessMessage } from '../../shared/ui/SuccessMessage';
import { CodeInput } from '../authentication/TwoFactorPage';

interface TwoFactor {
  isActive: boolean;
  isMandatory: boolean;
  /** Vrai si la personne l'a activée elle-même. */
  isChosen: boolean;
  canReceiveCode: boolean;
  email: string;
  codeLength: number;
  validityMinutes: number;
  trustDays: number;
  devices: { since: string; until: string; ip: string; userAgent: string }[];
}

const URL = '/account/two-factor';

/** Activation de la double authentification, et appareils où le code n'est plus demandé. */
export function AccountTwoFactorPage() {
  const { t } = useI18n();
  const client = useQueryClient();
  const { data: state, error } = useQuery({ queryKey: ['account', 'two-factor'], queryFn: () => api.get<TwoFactor>(URL) });
  const refresh = { onSuccess: () => client.invalidateQueries({ queryKey: ['account', 'two-factor'] }) };
  const sending = useMutation({ mutationFn: () => api.post<void>(`${URL}/code`) });
  const activating = useMutation({ mutationFn: (code: string) => api.post<void>(URL, { code }), ...refresh });
  const deactivating = useMutation({ mutationFn: () => api.delete<void>(URL), ...refresh });
  const forgetting = useMutation({ mutationFn: () => api.delete<void>(`${URL}/devices`), ...refresh });
  const steps = [sending, activating, deactivating, forgetting];
  const problem = error ?? steps.find((step) => step.error)?.error;
  const isSaved = [activating, deactivating, forgetting].some((step) => step.isSuccess);

  /** Le résultat de l'action précédente ne doit pas rester affiché. */
  function run(action: () => void) {
    steps.forEach((step) => step.reset());
    action();
  }

  if (!state) {
    return error && <ErrorMessage error={error} />;
  }
  const { isActive, isMandatory, isChosen, canReceiveCode, email, codeLength, validityMinutes, trustDays, devices } = state;
  const works = isActive && canReceiveCode;
  return (
    <div>
      <h3>{t('double_auth_titre')}</h3>
      <p>{t('double_auth_compte_explication')}</p>
      {problem && <ErrorMessage error={problem} />}
      {isSaved && <SuccessMessage>{t('message_records')}</SuccessMessage>}
      {works ? (
        <p>
          <i className="fa-solid fa-check text-success" /> {t('double_auth_active')} <b>{t('double_auth_methode_mail')}</b>
        </p>
      ) : (
        <p>
          <i className="fa-solid fa-xmark text-danger" /> {t(isActive ? 'double_auth_impossible' : 'double_auth_inactive')}
        </p>
      )}
      {isMandatory && <p>{t('double_auth_obligatoire')}</p>}

      {sending.isSuccess || activating.isError ? (
        <CodeForm explanation={t('double_auth_explication_mail', { '%nb%': codeLength, '%email%': email, '%duree%': validityMinutes })} onSubmit={(code) => activating.mutate(code, { onSuccess: () => sending.reset() })} />
      ) : (
        <>
          {!isActive && canReceiveCode && (
            <button className="btn btn-primary" type="button" disabled={sending.isPending} onClick={() => run(sending.mutate)}>
              {t('double_auth_utiliser')} {t('double_auth_methode_mail')}
            </button>
          )}
          {isChosen && !isMandatory && (
            <button className="btn btn-danger" type="button" disabled={deactivating.isPending} onClick={() => run(deactivating.mutate)}>
              {t('double_auth_desactiver')}
            </button>
          )}
        </>
      )}

      {trustDays > 0 && works && (
        <>
          <hr />
          <h4>{t('double_auth_appareils')}</h4>
          {devices.length === 0 ? (
            <p>{t('double_auth_appareils_aucun')}</p>
          ) : (
            <>
              <DeviceTable devices={devices} />
              <br />
              <button className="btn btn-default" type="button" disabled={forgetting.isPending} onClick={() => run(forgetting.mutate)}>
                {t('double_auth_appareils_oublier')}
              </button>
            </>
          )}
        </>
      )}
    </div>
  );
}

function CodeForm({ explanation, onSubmit }: { explanation: string; onSubmit: (code: string) => void }) {
  const { t } = useI18n();
  const [code, setCode] = useState('');
  return (
    <form
      autoComplete="off"
      onSubmit={(event: SubmitEvent) => {
        event.preventDefault();
        onSubmit(code);
      }}
    >
      <p>{explanation}</p>
      <div className="mb-3">
        <label htmlFor="code">{t('double_auth_code')}</label>
        <CodeInput value={code} maxWidth={200} onChange={setCode} />
      </div>
      <button className="btn btn-primary" type="submit">
        {t('double_auth_valider')}
      </button>
    </form>
  );
}

function DeviceTable({ devices }: { devices: TwoFactor['devices'] }) {
  const { t } = useI18n();
  return (
    <table className="table-bordered">
      <thead>
        <tr>
          {['begining_of_session', 'end_of_session', 'ip_adress', 'navigator'].map((title) => (
            <th key={title} className="col">
              {t(title)}
            </th>
          ))}
        </tr>
      </thead>
      <tbody>
        {devices.map(({ since, until, ip, userAgent }, index) => (
          <tr key={index}>
            <td>{formatDateTime(since)}</td>
            <td>{formatDateTime(until)}</td>
            <td>{ip}</td>
            <td>{userAgent}</td>
          </tr>
        ))}
      </tbody>
    </table>
  );
}
