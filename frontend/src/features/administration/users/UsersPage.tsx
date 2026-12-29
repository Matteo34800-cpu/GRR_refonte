import { useState, type FormEvent } from 'react';
import { Link } from 'react-router';

import { api } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import type { Column } from '../../../shared/ui/table/columns';
import { DataTable } from '../../../shared/ui/table/DataTable';
import { DeletionDialog } from '../form/DeletionDialog';
import { useSave } from '../form/useSave';
import { adminUrl } from '../menu';
import { useToasts } from '../toast';
import { STATUS_NAMES, userPath, useUsers, type Status, type UserRow } from './api';

/** Lettre et explication de chaque sorte de droit. */
const PRIVILEGES: Record<UserRow['privileges'][number], [string, string]> = {
  site: ['S', 'Administrateur de site'],
  area: ['A', 'Administrateur de domaine'],
  access: ['R', 'Accès restreint'],
  room: ['G', 'Gestionnaire de ressource'],
  users: ['U', 'Gestionnaire des utilisateurs'],
  mails: ['E', 'Averti par mail'],
};

const STATUS_COLORS: Record<Status, string> = { administrateur: 'red', gestionnaire_utilisateur: 'yellow', utilisateur: 'light-blue', visiteur: 'green' };

const BULK_ACTIONS = { activate: 'admin_user_rendre_actif', deactivate: 'admin_user_rendre_inactif', delete: 'delete' };

export function UsersPage() {
  const { t } = useI18n();
  const users = useUsers();
  const [selection, setSelection] = useState<string[]>([]);
  const [toDelete, setToDelete] = useState<string | null>(null);
  const remove = useSave((login: string) => api.delete(userPath(login)), undefined, 'del_user_succeed');
  const editUrl = (login: string) => `${adminUrl('admin_user_modify')}&p_user_login=${encodeURIComponent(login)}`;
  const selectable = users.filter(({ canEdit }) => canEdit).map(({ login }) => login);

  const columns: Column<UserRow>[] = [
    {
      title: t('admin_user_tout_selectionner'),
      header: (
        <input
          type="checkbox"
          title={t('admin_user_tout_selectionner')}
          checked={selectable.length > 0 && selection.length === selectable.length}
          onChange={(event) => setSelection(event.target.checked ? selectable : [])}
        />
      ),
      isControl: true,
      text: () => '',
      render: ({ login, canEdit }) => (
        <input
          type="checkbox"
          aria-label={login}
          disabled={!canEdit}
          checked={selection.includes(login)}
          onChange={(event) => setSelection(event.target.checked ? [...selection, login] : selection.filter((selected) => selected !== login))}
        />
      ),
    },
    { title: t('login_name'), text: ({ login }) => login, render: ({ login, canEdit }) => (canEdit ? <Link to={editUrl(login)}>{login}</Link> : login) },
    { title: t('names'), text: ({ name }) => name },
    { title: t('mail_user'), text: ({ email }) => email },
    {
      title: t('privileges'),
      text: ({ privileges }) => privileges.map((privilege) => PRIVILEGES[privilege][0]).join(' '),
      render: ({ privileges }) =>
        privileges.map((privilege) => (
          <span key={privilege} className="text-red" title={PRIVILEGES[privilege][1]}>
            {PRIVILEGES[privilege][0]}{' '}
          </span>
        )),
    },
    { title: t('statut'), text: ({ status }) => t(STATUS_NAMES[status]), render: ({ status }) => <span className={`text-${STATUS_COLORS[status]}`}>{t(STATUS_NAMES[status])}</span> },
    { title: t('activ_user'), text: ({ isActive }) => (isActive ? 'actif' : 'inactif') },
    { title: t('authentification'), text: ({ isLocal }) => (isLocal ? 'Locale' : 'Ext.') },
    {
      title: t('action'),
      text: () => '',
      render: ({ login, canEdit, canDelete }) => (
        <div className="btn-group btn-group-sm" role="group">
          {canEdit && (
            <Link to={editUrl(login)} className="btn btn-primary" title={t('edit')}>
              <i className="icon fa fa-edit" />
            </Link>
          )}
          {canDelete && (
            <button type="button" className="btn btn-danger" title={t('delete')} onClick={() => setToDelete(login)}>
              <i className="icon fa fa-trash" />
            </button>
          )}
        </div>
      ),
    },
  ];

  return (
    <div className="card">
      <div className="card-header">
        <Link to={adminUrl('admin_user_modify')} className="btn btn-success">
          <i className="icon fa fa-plus" /> {t('display_add_user')}
        </Link>
      </div>
      <div className="card-body p-0">
        <DataTable columns={columns} rows={users} rowKey={({ login }) => login} />
      </div>
      <BulkActions selection={selection} onDone={() => setSelection([])} />
      {toDelete && <DeletionDialog name={toDelete} onConfirm={() => remove.mutate(toDelete)} onClose={() => setToDelete(null)} />}
    </div>
  );
}

function BulkActions({ selection, onDone }: { selection: string[]; onDone: () => void }) {
  const { t } = useI18n();
  const toasts = useToasts();
  const [action, setAction] = useState('');
  const [isConfirming, setIsConfirming] = useState(false);
  const apply = useSave(
    () => api.post<{ count: number }>('/admin/users/bulk', { action, logins: selection }),
    onDone,
    ({ count }) => `${count} utilisateur(s) traité(s).`,
  );

  function submit(event: FormEvent) {
    event.preventDefault();
    if (selection.length === 0) {
      toasts.show('warning', 'Sélectionnez au moins un utilisateur.');
    } else if (action === 'delete') {
      setIsConfirming(true);
    } else {
      apply.mutate();
    }
  }

  return (
    <form className="card-footer" onSubmit={submit}>
      <div className="d-flex align-items-center gap-2">
        <select className="form-control form-control-sm w-auto" aria-label={t('admin_user_action_groupee')} required value={action} onChange={(event) => setAction(event.target.value)}>
          <option value="">{t('admin_user_action_groupee')}</option>
          {Object.entries(BULK_ACTIONS).map(([name, label]) => (
            <option key={name} value={name}>
              {t(label)}
            </option>
          ))}
        </select>
        <button type="submit" className="btn btn-primary btn-sm" disabled={apply.isPending}>
          <i className="fas fa-check mr-1" />
          {t('admin_appliquer')}
        </button>
      </div>
      {isConfirming && <DeletionDialog name={selection.join(', ')} onConfirm={() => apply.mutate()} onClose={() => setIsConfirming(false)} />}
    </form>
  );
}
