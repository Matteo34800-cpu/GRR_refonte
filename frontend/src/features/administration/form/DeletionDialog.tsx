import { useI18n } from '../../../shared/i18n/i18n';
import { Dialog } from '../../../shared/ui/Dialog';

interface Props {
  /** Ce qui va être supprimé. */
  name: string;
  onConfirm: () => void;
  onClose: () => void;
}

/** Demande confirmation avant une suppression. */
export function DeletionDialog({ name, onConfirm, onClose }: Props) {
  const { t } = useI18n();
  return (
    <Dialog
      label={t('confirm_del')}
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
        <h4 className="modal-title">{t('confirm_del')}</h4>
      </div>
      <div className="modal-body bg-warning">
        {t('confirm_del')} : {name}
      </div>
    </Dialog>
  );
}
