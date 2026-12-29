import type { ReactNode } from 'react';

import { useI18n } from '../../../shared/i18n/i18n';
import { Dialog } from '../../../shared/ui/Dialog';

interface Props {
  title: string;
  onConfirm: () => void;
  onClose: () => void;
  children: ReactNode;
}

/** Question à laquelle on répond par oui ou non avant une action qui ne s'annule pas. */
export function ConfirmationDialog({ title, onConfirm, onClose, children }: Props) {
  const { t } = useI18n();
  return (
    <Dialog
      label={title}
      onClose={onClose}
      footer={
        <div className="modal-footer justify-content-between bg-warning">
          <button type="button" className="btn btn-outline-dark" onClick={onClose}>
            {t('NO')}
          </button>
          <button
            type="button"
            className="btn btn-danger"
            onClick={() => {
              onConfirm();
              onClose();
            }}
          >
            {t('YES')}
          </button>
        </div>
      }
    >
      <div className="modal-header bg-warning">
        <h4 className="modal-title">{title}</h4>
      </div>
      <div className="modal-body bg-warning">{children}</div>
    </Dialog>
  );
}
