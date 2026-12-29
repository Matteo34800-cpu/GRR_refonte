import { useState } from 'react';

import { api } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import { Dialog } from '../../../shared/ui/Dialog';
import type { Column } from '../../../shared/ui/table/columns';
import { DataTable } from '../../../shared/ui/table/DataTable';
import { Card } from '../form/Card';
import { useSave } from '../form/useSave';
import { STATUS_NAMES, useAccountRequests, type AccountRequest, type Status } from './api';

/** Une demande ne donne pas un compte de gestionnaire. */
const STATUSES = ['visiteur', 'utilisateur'] as const;

interface Decision {
  login: string;
  status: Status;
}

export function AccountRequestsPage() {
  const { t } = useI18n();
  const { defaultStatus, requests } = useAccountRequests();
  const [changes, setChanges] = useState<Record<number, Partial<Decision>>>({});
  const [toRefuse, setToRefuse] = useState<AccountRequest | null>(null);
  const decisionOn = ({ id, suggestedLogin }: AccountRequest): Decision => ({ login: suggestedLogin, status: defaultStatus, ...changes[id] });
  const accept = useSave((request: AccountRequest) => api.post(`/admin/account-requests/${request.id}/accept`, decisionOn(request)));
  const refuse = useSave((id: number) => api.post(`/admin/account-requests/${id}/refuse`));

  const change = (id: number, change: Partial<Decision>) => setChanges({ ...changes, [id]: { ...changes[id], ...change } });
  const formId = ({ id }: AccountRequest) => `demande-${id}`;

  const columns: Column<AccountRequest>[] = [
    {
      title: t('login_name'),
      isControl: true,
      text: () => '',
      render: (request) => (
        <input
          type="text"
          className="form-control form-control-sm"
          form={formId(request)}
          aria-label={t('login_name')}
          pattern="[A-Za-z0-9_@.\-]+"
          required
          value={decisionOn(request).login}
          onChange={(event) => change(request.id, { login: event.target.value })}
        />
      ),
    },
    { title: t('last_name'), text: ({ lastName }) => lastName },
    { title: t('first_name'), text: ({ firstName }) => firstName },
    { title: t('mail_user'), text: ({ email }) => email },
    { title: t('admin_user_demandes_telephone'), text: ({ phone }) => phone },
    { title: t('admin_user_demandes_commentaire'), text: ({ comment }) => comment },
    { title: t('admin_user_demandes_date'), text: ({ receivedOn }) => receivedOn.split('-').reverse().join('/'), sortBy: ({ receivedOn }) => receivedOn },
    {
      title: t('statut'),
      isControl: true,
      text: () => '',
      render: (request) => (
        <select className="form-control form-control-sm" aria-label={t('statut')} value={decisionOn(request).status} onChange={(event) => change(request.id, { status: event.target.value as Status })}>
          {STATUSES.map((status) => (
            <option key={status} value={status}>
              {t(STATUS_NAMES[status])}
            </option>
          ))}
        </select>
      ),
    },
    {
      title: t('action'),
      isControl: true,
      text: () => '',
      render: (request) => (
        <form
          id={formId(request)}
          className="text-nowrap"
          onSubmit={(event) => {
            event.preventDefault();
            accept.mutate(request);
          }}
        >
          <button type="submit" className="btn btn-success btn-xs" title={t('admin_user_demandes_accepter')} disabled={accept.isPending}>
            <i className="icon fa fa-check" />
          </button>{' '}
          <button type="button" className="btn btn-danger btn-xs" title={t('admin_user_demandes_refuser')} onClick={() => setToRefuse(request)}>
            <i className="icon fa fa-times" />
          </button>
        </form>
      ),
    },
  ];

  return (
    <Card title={t('admin_user_demandes')}>
      <DataTable columns={columns} rows={requests} rowKey={({ id }) => id} />
      {toRefuse && (
        <RefusalDialog
          name={`${toRefuse.firstName} ${toRefuse.lastName}`}
          onConfirm={() => {
            refuse.mutate(toRefuse.id);
            setToRefuse(null);
          }}
          onClose={() => setToRefuse(null)}
        />
      )}
    </Card>
  );
}

function RefusalDialog({ name, onConfirm, onClose }: { name: string; onConfirm: () => void; onClose: () => void }) {
  const { t } = useI18n();
  return (
    <Dialog
      label={t('admin_user_demandes_refuser')}
      onClose={onClose}
      footer={
        <div className="modal-footer justify-content-between">
          <button type="button" className="btn btn-outline-dark" onClick={onClose}>
            {t('cancel')}
          </button>
          <button type="button" className="btn btn-danger" onClick={onConfirm}>
            {t('admin_user_demandes_refuser')}
          </button>
        </div>
      }
    >
      <div className="modal-body">
        <strong>{name}</strong>
        <p className="mb-0">{t('admin_user_demandes_refuser_confirm')}</p>
      </div>
    </Dialog>
  );
}
