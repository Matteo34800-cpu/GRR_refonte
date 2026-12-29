import { useMutation } from '@tanstack/react-query';
import { useState, type FormEvent } from 'react';

import { api } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import { useToasts } from '../toast';
import { backupForm, type CheckedBackup } from './RestorationSteps';

/** Choix de la sauvegarde. Rien n'est encore remplacé : le serveur vérifie seulement le fichier. */
export function RestorationForm({ onChecked }: { onChecked: (backup: CheckedBackup) => void }) {
  const { t } = useI18n();
  const toasts = useToasts();
  const [file, setFile] = useState<File | null>(null);
  const check = useMutation({
    mutationFn: async (chosen: File) => ({ file: chosen, ...(await api.post<Omit<CheckedBackup, 'file'>>('/admin/restoration/check', backupForm(chosen))) }),
    onSuccess: onChecked,
    onError: toasts.failed,
  });

  function submit(event: FormEvent) {
    event.preventDefault();
    if (file) {
      check.mutate(file);
    }
  }

  return (
    <form className="card card-danger" aria-label={t('explain_restore')} onSubmit={submit}>
      <div className="card-header">
        <h3 className="card-title">{t('Restauration_de_la_base_GRR')}</h3>
      </div>
      <div className="card-body">
        <p>{t('explain_restore')}</p>
        <p>
          <i>{t('warning_restore')}</i>
        </p>
        <input type="file" accept=".sql" required aria-label={t('Restauration_de_la_base_GRR')} onChange={(event) => setFile(event.target.files?.[0] ?? null)} />
      </div>
      <div className="card-footer">
        <button type="submit" className="btn btn-danger" disabled={check.isPending}>
          {t('Restaurer_la_sauvegarde')}
        </button>
      </div>
    </form>
  );
}
