import { useMutation, useQuery } from '@tanstack/react-query';
import type { SubmitEvent } from 'react';
import { useSearchParams } from 'react-router';

import { api } from '../../shared/api/client';
import { useI18n } from '../../shared/i18n/i18n';

/** Page ouverte depuis le lien d'un mail, sans connexion. */
export function UnsubscribePage() {
  const { t } = useI18n();
  const [query] = useSearchParams();
  const token = query.get('token') ?? '';
  const { data, error } = useQuery({
    queryKey: ['mail-unsubscription', token],
    queryFn: () => api.get<{ email: string }>(`/mail-unsubscription?${new URLSearchParams({ token })}`),
    retry: false,
  });
  const confirmation = useMutation({ mutationFn: () => api.post<void>('/mail-unsubscription', { token }) });
  const refusal = error ?? confirmation.error;

  function submit(event: SubmitEvent) {
    event.preventDefault();
    confirmation.mutate();
  }

  return (
    <div className="container" style={{ maxWidth: 640 }}>
      {/* L'adresse signée ne doit pas partir vers un autre site */}
      <meta name="referrer" content="no-referrer" />
      <h2>{t('desinscription_titre')}</h2>
      {refusal && (
        <div className="alert alert-danger" role="alert">
          {t(refusal.message)}
        </div>
      )}
      {confirmation.isSuccess && (
        <div className="alert alert-success" role="alert">
          {t('desinscription_ok')}
        </div>
      )}
      {data && !refusal && !confirmation.isSuccess && (
        <form onSubmit={submit}>
          <p>{t('desinscription_explication')}</p>
          <p>
            <b>{data.email}</b>
          </p>
          <button type="submit" className="btn btn-primary" disabled={confirmation.isPending}>
            {t('desinscription_valider')}
          </button>
        </form>
      )}
    </div>
  );
}
