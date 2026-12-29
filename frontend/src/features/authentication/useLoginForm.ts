import { useMutation } from '@tanstack/react-query';
import type { FormEvent } from 'react';
import { useSearchParams } from 'react-router';

import { ApiError } from '../../shared/api/client';
import { useI18n } from '../../shared/i18n/i18n';
import { openPage, signIn } from './session';

export function useLoginForm() {
  const { t } = useI18n();
  const [query] = useSearchParams();
  const { mutate, isPending, error } = useMutation({
    mutationFn: (form: FormData) => signIn(String(form.get('login')), String(form.get('password')), query.get('url')),
    onSuccess: (url) => openPage(url),
  });

  return {
    isPending,
    onSubmit: (event: FormEvent<HTMLFormElement>) => {
      event.preventDefault();
      mutate(new FormData(event.currentTarget));
    },
    error: error ? (error instanceof ApiError ? describeRefusal(error, t) : error.message) : refusalIn(query, t),
  };
}

/** Refus de la connexion unique, annoncés dans l'adresse : seulement ceux de GRR, pour qu'un lien ne puisse pas y mettre son texte. */
const SINGLE_SIGN_ON_REFUSALS = ['echec_authentification_cas', 'echec_authentification_ldap', 'importation_impossible', 'connexion_a_grr_non_autorisee', 'msg_login3', 'echec_authentification_ip'];

function refusalIn(query: URLSearchParams, t: ReturnType<typeof useI18n>['t']): string | null {
  const refusal = query.get('refus');
  return refusal === null ? null : [t('echec_connexion_GRR'), SINGLE_SIGN_ON_REFUSALS.includes(refusal) && t(refusal)].filter(Boolean).join(' ');
}

function describeRefusal({ message, params }: ApiError, t: ReturnType<typeof useI18n>['t']): string {
  const hours = message === 'echec_authentification_horaire' ? ` ${params['%from%']} - ${params['%to%']}` : '';
  return `${t('echec_connexion_GRR')} ${t(message, params)}${hours}`;
}
