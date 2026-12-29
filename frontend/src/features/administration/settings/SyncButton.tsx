import { useState, type ReactNode } from 'react';

import { api } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import { ConfirmationDialog } from '../form/ConfirmationDialog';
import { useSave } from '../form/useSave';

interface Props {
  /** Préférence des comptes à remplacer par le réglage du site. */
  preference: 'theme' | 'locale' | 'list-type' | 'places';
  question: string;
  className?: string;
  children?: ReactNode;
}

/** Donne à tous les comptes la valeur choisie, une fois enregistrée. */
export function SyncButton({ preference, question, className = '', children }: Props) {
  const { t } = useI18n();
  const [isAsking, setIsAsking] = useState(false);
  const sync = useSave(() => api.post(`/admin/preferences/${preference}/sync`), undefined, 'admin_page_reservation_sync_terminee');
  return (
    <>
      <button type="button" className={`btn btn-warning ${className}`} title={question} disabled={sync.isPending} onClick={() => setIsAsking(true)}>
        <i className="icon fas fa-sync" /> {children}
      </button>
      {isAsking && (
        <ConfirmationDialog title={t('admin_synchronisation')} onConfirm={() => sync.mutate()} onClose={() => setIsAsking(false)}>
          {question}
        </ConfirmationDialog>
      )}
    </>
  );
}
