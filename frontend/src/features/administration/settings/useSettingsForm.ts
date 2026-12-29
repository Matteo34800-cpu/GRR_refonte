import { useMutation, useQueryClient, useSuspenseQuery } from '@tanstack/react-query';
import type { FormEvent } from 'react';

import { api } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import { useForm, type Form } from '../form/useForm';
import { useToasts } from '../toast';

interface SettingsPage<Values, Context> {
  values: Values;
  context: Context;
}

interface Notice {
  level: 'info' | 'warning';
  text: string;
  params: Record<string, string>;
}

/** Intitulé de chaque réglage de la page : une clé de traduction, ou un texte. */
export type Labels<Values> = Partial<Record<keyof Values & string, string>>;

export interface SettingsForm<Values, Context> extends Form<Values> {
  context: Context;
  /** Identifiant, intitulé, valeur et changement d'un réglage, à donner à son champ. */
  field: <Name extends keyof Values & string>(name: Name) => { id: string; label: string; value: Values[Name]; onChange: (value: Values[Name]) => void };
  submit: (event?: FormEvent) => void;
  save: (extra?: object) => void;
  isSaving: boolean;
}

interface Options {
  /** Ce qui ne s'enregistre pas avec les réglages, comme une image. */
  alsoSave?: () => Promise<unknown>;
  /** Renvoie vrai si l'erreur est traitée par la page. */
  onError?: (error: Error) => boolean;
}

/** Nom d'un réglage dans la page, comme dans l'ancienne version : la recherche de l'administration y mène. */
export const fieldId = (name: string) => `p_${name}`;

/** Champs proposés par la recherche de l'administration. */
export const searchableFields = (labels: Record<string, string>) => Object.fromEntries(Object.entries(labels).map(([name, label]) => [fieldId(name), label]));

/** Page de réglages : charge ses valeurs, les garde pendant la saisie et les enregistre ensemble. */
export function useSettingsForm<Values extends object, Context = object>(page: string, labels: Labels<Values>, { alsoSave, onError }: Options = {}): SettingsForm<Values, Context> {
  const { t } = useI18n();
  const toasts = useToasts();
  const queryClient = useQueryClient();
  const path = `/admin/settings/${page}`;
  const { data } = useSuspenseQuery({ queryKey: ['admin', 'settings', page], queryFn: () => api.get<SettingsPage<Values, Context>>(path) });
  const form = useForm(data.values);
  const { mutate, isPending } = useMutation({
    mutationFn: async (extra: object) => {
      const { notices } = await api.put<{ notices: Notice[] }>(path, { ...form.values, ...extra });
      await alsoSave?.();
      return notices;
    },
    onSuccess: (notices) => {
      toasts.show('success', t('message_records'));
      notices.forEach(({ level, text, params }) => toasts.show(level, t(text, params)));
      return queryClient.invalidateQueries();
    },
    onError: (error) => onError?.(error) || toasts.failed(error),
  });
  return {
    ...form,
    context: data.context,
    field: (name) => ({ id: fieldId(name), label: t(labels[name] ?? name), ...form.bind(name) }),
    submit: (event) => {
      event?.preventDefault();
      mutate({});
    },
    save: (extra = {}) => mutate(extra),
    isSaving: isPending,
  };
}
