import { useMutation } from '@tanstack/react-query';
import type { FormEvent } from 'react';
import { useSearchParams } from 'react-router';

import { ApiError } from '../../shared/api/client';
import { useI18n } from '../../shared/i18n/i18n';
import { openPage, safeReturnPath, signIn } from './session';

export function useLoginForm() {
  const { t } = useI18n();
  const [query] = useSearchParams();
  const { mutate, isPending, error } = useMutation({
    mutationFn: (form: FormData) => signIn(String(form.get('login')), String(form.get('password'))),
    onSuccess: () => openPage(safeReturnPath(query.get('url'))),
  });

  return {
    isPending,
    onSubmit: (event: FormEvent<HTMLFormElement>) => {
      event.preventDefault();
      mutate(new FormData(event.currentTarget));
    },
    error: error && (error instanceof ApiError ? describeRefusal(error, t) : error.message),
  };
}

function describeRefusal({ message, params }: ApiError, t: ReturnType<typeof useI18n>['t']): string {
  const hours = message === 'echec_authentification_horaire' ? ` ${params['%from%']} - ${params['%to%']}` : '';
  return `${t('echec_connexion_GRR')} ${t(message, params)}${hours}`;
}
