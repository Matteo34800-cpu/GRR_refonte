import { useMutation, useQueryClient } from '@tanstack/react-query';
import { useState } from 'react';

import { api } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import { Card } from '../form/Card';
import { ConfirmationDialog } from '../form/ConfirmationDialog';
import { useToasts } from '../toast';

/** Nombres effacés, nuls pour ce qui n'était pas demandé. */
interface Result {
  bookings: number | null;
  links: number | null;
  accounts: number | null;
}

const RESULT_LABELS = { bookings: 'tables_reservations', links: 'tables_liaison', accounts: 'table_utilisateurs' };

const ACTIONS = {
  links: { label: 'admin_purge_tables_liaison', question: 'admin_purge_tables_confirm', color: 'primary' },
  unprivileged: { label: 'admin_purge_accounts_sauf_privileges', question: 'admin_purge_accounts_confirm4', color: 'warning m-1' },
  accounts: { label: 'admin_purge_accounts', question: 'admin_purge_accounts_confirm', color: 'danger m-1' },
  bookings: { label: 'admin_purge_accounts_with_bookings', question: 'admin_purge_accounts_confirm2', color: 'danger m-1' },
};

type Action = keyof typeof ACTIONS;

/** Efface les comptes créés par une connexion externe. */
export function AccountPurgePage() {
  const { t } = useI18n();
  const toasts = useToasts();
  const queryClient = useQueryClient();
  const [asked, setAsked] = useState<Action | null>(null);
  const purge = useMutation({
    mutationFn: (action: Action) => api.post<Result>('/admin/account-purge', { action }),
    onSuccess: () => queryClient.invalidateQueries(),
    onError: toasts.failed,
  });
  const button = (action: Action) => (
    <button key={action} type="button" className={`btn btn-${ACTIONS[action].color}`} disabled={purge.isPending} onClick={() => setAsked(action)}>
      {t(ACTIONS[action].label)}
    </button>
  );
  return (
    <>
      {purge.data && (
        <div className="alert alert-info" role="status">
          <h4>
            <i className="icon fa fa-info" /> {t('admin_purge_resultat')}
          </h4>
          <ul className="mb-0">
            {(['bookings', 'links', 'accounts'] as const).map(
              (kind) =>
                purge.data[kind] !== null && (
                  <li key={kind}>
                    {t(RESULT_LABELS[kind])}
                    {t('deux_points')}
                    {purge.data[kind]}
                    {t('entres_supprimees')}
                  </li>
                ),
            )}
          </ul>
        </div>
      )}
      <div className="alert alert-warning">
        <h4>
          <i className="icon fa fa-warning" /> {t('attention')}
        </h4>
        {t('admin_backup_recommande')}
      </div>
      <Card title={t('admin_purge_tables_liaison')} footer={<div className="text-center">{button('links')}</div>}>
        <p className="mb-0">{t('admin_clean_accounts_desc')}</p>
      </Card>
      <Card className="card-danger card-outline" title={t('admin_purge_accounts')} footer={<div className="d-flex flex-wrap justify-content-center">{(['unprivileged', 'accounts', 'bookings'] as const).map(button)}</div>}>
        <p className="mb-0" style={{ whiteSpace: 'pre-line' }}>
          {t('admin_purge_accounts_desc')}
        </p>
      </Card>
      {asked && (
        <ConfirmationDialog title={t(ACTIONS[asked].label)} onConfirm={() => purge.mutate(asked)} onClose={() => setAsked(null)}>
          {t(ACTIONS[asked].question)}
        </ConfirmationDialog>
      )}
    </>
  );
}
