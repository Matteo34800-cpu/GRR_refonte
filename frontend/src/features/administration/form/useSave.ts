import { useMutation, useQueryClient } from '@tanstack/react-query';

import { useToasts } from '../toast';

/** Envoie une modification, l'annonce, puis recharge ce qui est affiché. */
export function useSave<Values = void, Result = unknown>(send: (values: Values) => Promise<Result>, onSaved?: (result: Result) => unknown) {
  const queryClient = useQueryClient();
  const toasts = useToasts();
  return useMutation({
    mutationFn: send,
    onSuccess: async (result) => {
      toasts.saved();
      // Si l'enregistrement change de page, ne pas recharger celle que l'on quitte
      await onSaved?.(result);
      await queryClient.invalidateQueries();
    },
    onError: toasts.failed,
  });
}
