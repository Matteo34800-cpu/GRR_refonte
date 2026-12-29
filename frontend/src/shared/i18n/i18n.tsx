import { useSuspenseQuery } from '@tanstack/react-query';
import { createContext, useContext, useEffect, useMemo, useState, type ReactNode } from 'react';

import { api } from '../api/client';

export type Translate = (key: string, params?: Record<string, string | number>) => string;

interface I18n {
  locale: string;
  setLocale: (locale: string) => void;
  t: Translate;
}

const STORAGE_KEY = 'grr_locale';
const I18nContext = createContext<I18n | null>(null);

/** Oublie la langue choisie dans le bandeau : la langue du compte s'applique alors. */
export function forgetChosenLocale(): void {
  sessionStorage.removeItem(STORAGE_KEY);
}

export function createTranslate(messages: Record<string, string>): Translate {
  return (key, params = {}) =>
    Object.entries(params).reduce((text, [name, value]) => text.replaceAll(name, String(value)), messages[key] ?? key);
}

/** Charge le catalogue de la langue choisie. Les textes sont ceux de translations/, communs avec l'ancienne version. */
export function I18nProvider({ defaultLocale, available, children }: { defaultLocale: string; available: string[]; children: ReactNode }) {
  const [chosen, setChosen] = useState(() => sessionStorage.getItem(STORAGE_KEY));
  const locale = chosen && available.includes(chosen) ? chosen : defaultLocale;
  const { data: messages } = useSuspenseQuery({
    queryKey: ['translations', locale],
    queryFn: () => api.get<Record<string, string>>(`/translations/${locale}`),
    staleTime: Infinity,
  });

  useEffect(() => {
    document.documentElement.lang = locale;
  }, [locale]);

  const value = useMemo<I18n>(
    () => ({
      locale,
      setLocale: (next) => {
        sessionStorage.setItem(STORAGE_KEY, next);
        setChosen(next);
      },
      t: createTranslate(messages),
    }),
    [locale, messages],
  );
  return <I18nContext value={value}>{children}</I18nContext>;
}

export function useI18n(): I18n {
  const value = useContext(I18nContext);
  if (!value) {
    throw new Error("useI18n doit être appelé à l'intérieur de I18nProvider");
  }
  return value;
}
