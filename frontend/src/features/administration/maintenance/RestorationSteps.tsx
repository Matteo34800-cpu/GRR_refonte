import { useMutation } from '@tanstack/react-query';
import { useState } from 'react';
import { Link } from 'react-router';

import { api } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import { ConfirmationDialog } from '../form/ConfirmationDialog';
import { useToasts } from '../toast';

export interface CheckedBackup {
  file: File;
  database: string;
  information: string[];
}

export function backupForm(file: File): FormData {
  const form = new FormData();
  form.append('file', file);
  return form;
}

/** Montre ce que contient la sauvegarde, demande confirmation, puis donne le résultat. */
export function RestorationSteps({ backup, onCancel }: { backup: CheckedBackup; onCancel: () => void }) {
  const { t } = useI18n();
  const toasts = useToasts();
  const [isConfirming, setIsConfirming] = useState(false);
  const restore = useMutation({
    mutationFn: () => api.post<{ count: number; errors: string[] }>('/admin/restoration', backupForm(backup.file)),
    onError: toasts.failed,
  });
  const result = restore.data;
  return (
    <div className="card card-primary card-outline">
      <div className="card-header">
        <h3 className="card-title">
          {t('Restauration_de_la_base_GRR')} : {backup.file.name}
        </h3>
      </div>
      <div className="card-body">
        {result ? (
          <>
            <div className={`alert mb-0 ${result.errors.length > 0 ? 'alert-warning' : 'alert-success'}`} role="status">
              <i className={`icon fas ${result.errors.length > 0 ? 'fa-exclamation-triangle' : 'fa-check'}`} /> {t('admin_open_mysql_termine', { '%nb%': result.count })}{' '}
              {result.errors.length > 0 ? t('admin_open_mysql_avec_erreurs', { '%nb%': result.errors.length }) : t('admin_open_mysql_sans_erreur')}
            </div>
            {result.errors.length > 0 && (
              <div className="mt-3">
                {result.errors.map((query, index) => (
                  <pre key={index} className="border p-2 mb-2 small">
                    {query}
                  </pre>
                ))}
              </div>
            )}
          </>
        ) : (
          <>
            <ul className="list-unstyled mb-3">
              <li>
                {t('admin_open_mysql_bdd')} : {backup.database}
              </li>
              {backup.information.map((line) => (
                <li key={line}>{line}</li>
              ))}
            </ul>
            <div className="alert alert-warning mb-0">
              <i className="icon fas fa-exclamation-triangle" /> {t('warning_restore')}
            </div>
          </>
        )}
      </div>
      <div className="card-footer d-flex justify-content-between">
        {result ? (
          // Recharge toute l'application : les comptes et les réglages ne sont plus les mêmes
          <Link to="/login" className="btn btn-primary" reloadDocument>
            <i className="fa fa-sign-in-alt" /> {t('msg_logout3')}
          </Link>
        ) : (
          <>
            <button type="button" className="btn btn-secondary" disabled={restore.isPending} onClick={onCancel}>
              {t('cancel')}
            </button>
            <button type="button" className="btn btn-danger" disabled={restore.isPending} onClick={() => setIsConfirming(true)}>
              <i className="fa fa-database" /> {t('Restaurer_la_sauvegarde')}
            </button>
          </>
        )}
      </div>
      {isConfirming && (
        <ConfirmationDialog title={t('Restauration_de_la_base_GRR')} onConfirm={() => restore.mutate()} onClose={() => setIsConfirming(false)}>
          {t('warning_restore')}
        </ConfirmationDialog>
      )}
    </div>
  );
}
