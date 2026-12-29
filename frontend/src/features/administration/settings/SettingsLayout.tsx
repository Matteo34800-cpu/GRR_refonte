import type { FormEvent, ReactNode } from 'react';

import { FloatingButtons } from '../form/FloatingButtons';

/** Formulaire d'une page de réglages, avec son bouton d'enregistrement toujours visible. */
export function SettingsLayout({ form, children }: { form: { submit: (event: FormEvent) => void; isSaving: boolean }; children: ReactNode }) {
  return (
    <form onSubmit={form.submit}>
      {children}
      <FloatingButtons isSaving={form.isSaving} />
    </form>
  );
}
