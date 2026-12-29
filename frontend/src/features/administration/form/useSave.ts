import { useMutation, useQueryClient } from '@tanstack/react-query';

import { useI18n } from '../../../shared/i18n/i18n';
import { useToasts } from '../toast';

/** Envoie une modification, l'annonce avec « message » (une clé de traduction, ou un texte tiré du résultat), puis recharge ce qui est affiché. */
export function useSave<Values = void, Result = unknown>(send: (values: Values) => Promise<Result>, onSaved?: (result: Result) => unknown, message: string | ((result: Result) => string) = 'message_records') {
  const queryClient = useQueryClient();
  const toasts = useToasts();
  const { t } = useI18n();
  return useMutation({
    mutationFn: send,
    onSuccess: async (result) => {
      toasts.show('success', typeof message === 'string' ? t(message) : message(result));
      // Si l'enregistrement change de page, ne pas recharger celle que l'on quitte
      await onSaved?.(result);
      await queryClient.invalidateQueries();
    },
    onError: toasts.failed,
  });
}
