import { useMutation, useQueryClient, useSuspenseQuery } from '@tanstack/react-query';
import { useState } from 'react';
import { Link } from 'react-router';

import { api } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import { Card } from '../form/Card';
import { adminUrl, useAdminMenu } from '../menu';
import { useToasts } from '../toast';
import { CleaningBeforeDate, FullCleaning } from './CleaningForms';
import { RestorationForm } from './RestorationForm';
import { RestorationSteps, type CheckedBackup } from './RestorationSteps';

const PURGE_PAGE = 'admin_purge_accounts';
const BACKUP_URL = '/api/admin/backup';

interface Database {
  tables: { name: string; count: number }[];
  groups: { id: number; name: string }[];
  canRestore: boolean;
}

/** Sauvegarder la base, la restaurer et en effacer ce qui ne sert plus. */
export function DatabasePage() {
  const { t } = useI18n();
  const { data } = useSuspenseQuery({ queryKey: ['admin', 'maintenance'], queryFn: () => api.get<Database>('/admin/maintenance') });
  const { pages } = useAdminMenu();
  const [backup, setBackup] = useState<CheckedBackup | null>(null);

  if (backup) {
    return <RestorationSteps backup={backup} onCancel={() => setBackup(null)} />;
  }
  return (
    <>
      <div className="callout callout-danger">
        {t('avertissement_actions_irreverssibles')} <a href={BACKUP_URL}>{t('submit_backup')}</a>
      </div>
      <div className="box box-success">
        <div className="box-header">
          <h3 className="box-title">{t('admin_nettoyage_bdd_bloc')}</h3>
        </div>
        <div className="box-body">
          <div className="row">
            <div className="col-sm-6">
              <Card className="card-info" title={t('bdd_informations')}>
                <table className="table table-sm">
                  <tbody>
                    <tr>
                      <th>{t('bdd_nom_table')}</th>
                      <th>{t('bdd_nombre_enregistrement')}</th>
                    </tr>
                    {data.tables.map(({ name, count }) => (
                      <tr key={name}>
                        <td>{name}</td>
                        <td>{count}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </Card>
            </div>
            <div className="col-sm-6">
              <Card
                className="card-success"
                title={t('title_backup')}
                footer={
                  <a className="btn btn-success" href={BACKUP_URL}>
                    {t('submit_backup')}
                  </a>
                }
              >
                <p>{t('explain_backup')}</p>
                <p>
                  <i>{t('warning_message_backup')}</i>
                </p>
              </Card>
              {data.canRestore && <RestorationForm onChecked={setBackup} />}
              <Card className="card-warning" title={t('action')}>
                <AcceptBookingsButton />
                {pages.includes(PURGE_PAGE) && (
                  <Link to={adminUrl(PURGE_PAGE)} className="btn btn-primary btn-block">
                    {t('admin_purge_accounts')}
                  </Link>
                )}
              </Card>
              <CleaningBeforeDate />
              <FullCleaning groups={data.groups} />
            </div>
          </div>
        </div>
      </div>
    </>
  );
}

function AcceptBookingsButton() {
  const { t } = useI18n();
  const toasts = useToasts();
  const queryClient = useQueryClient();
  const accept = useMutation({
    mutationFn: () => api.post('/admin/maintenance/accept-bookings'),
    onSuccess: () => {
      toasts.show('success', t('message_records'));
      return queryClient.invalidateQueries();
    },
    onError: toasts.failed,
  });
  return (
    <button type="button" className="btn btn-outline-warning btn-block btn-flat" disabled={accept.isPending} onClick={() => accept.mutate()}>
      <i className="fa fa-check" /> {t('valide_toutes_moderation')}
    </button>
  );
}
