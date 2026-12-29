import { useState } from 'react';
import { Link } from 'react-router';

import { api } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import type { Column } from '../../../shared/ui/table/columns';
import { DataTable } from '../../../shared/ui/table/DataTable';
import { DeletionDialog } from '../form/DeletionDialog';
import { useSave } from '../form/useSave';
import { adminUrl } from '../menu';
import { useGroups, type GroupRow } from './api';

export function GroupsPage() {
  const { t } = useI18n();
  const groups = useGroups();
  const [toDelete, setToDelete] = useState<GroupRow | null>(null);
  const remove = useSave((id: number) => api.delete(`/admin/groups/${id}`), undefined, 'del_group_succeed');
  const sync = useSave((id: number) => api.post(`/admin/groups/${id}/sync`), undefined, 'admin_msg_groupe_synchro');

  const columns: Column<GroupRow>[] = [
    { title: t('name'), text: ({ name }) => name },
    { title: t('description'), text: ({ description }) => description },
    { title: t('groupe_membres'), text: ({ memberCount }) => String(memberCount), sortBy: ({ memberCount }) => memberCount },
    { title: t('statut'), text: ({ isArchived }) => (isArchived ? t('archiver') : ''), render: ({ isArchived }) => isArchived && <span className="text-danger">{t('archiver')}</span> },
    {
      title: t('action'),
      text: () => '',
      render: (group) => (
        <div className="btn-group btn-group-sm" role="group">
          <Link to={`${adminUrl('admin_groupe_edit')}&p_idgroupe=${group.id}`} className="btn btn-primary" title={t('edit')}>
            <i className="icon fa fa-edit" />
          </Link>
          <button type="button" className="btn btn-warning" title={t('admin_synchronisation')} disabled={sync.isPending} onClick={() => sync.mutate(group.id)}>
            <i className="icon fa fa-sync" />
          </button>
          <button type="button" className="btn btn-danger" title={t('delete')} onClick={() => setToDelete(group)}>
            <i className="icon fa fa-trash" />
          </button>
        </div>
      ),
    },
  ];

  return (
    <div className="card">
      <div className="card-header">
        <Link to={adminUrl('admin_groupe_edit')} className="btn btn-success">
          <i className="icon fa fa-plus" /> {t('groupe_add')}
        </Link>
      </div>
      <div className="card-body p-0">
        <DataTable columns={columns} rows={groups} rowKey={({ id }) => id} />
      </div>
      {toDelete && <DeletionDialog name={toDelete.name} onConfirm={() => remove.mutate(toDelete.id)} onClose={() => setToDelete(null)} />}
    </div>
  );
}
