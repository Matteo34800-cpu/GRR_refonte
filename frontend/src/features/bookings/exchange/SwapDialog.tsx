import { ApiError } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import { Dialog } from '../../../shared/ui/Dialog';
import { Icon } from '../../../shared/ui/Dropdown';
import { useExchange, useExchangePreview } from './api';
import { BeforeAfter } from './tables';

/** Confirmation d'un échange demandé en lâchant une réservation sur une autre. */
export function SwapDialog({ id, otherId, onClose }: { id: number; otherId: number; onClose: () => void }) {
  const { t } = useI18n();
  const { data, error } = useExchangePreview(id, otherId);
  const exchange = useExchange(id, otherId, onClose);
  const refusal = error ?? exchange.error;
  if (!data && !refusal) {
    return null;
  }

  return (
    <Dialog
      label={t('swap_entry')}
      onClose={onClose}
      isWide
      footer={
        <p className="text-end">
          <button type="button" className="btn btn-danger" onClick={onClose}>
            {t('cancel')}
          </button>{' '}
          {!refusal && (
            <button type="button" className="btn btn-primary" disabled={exchange.isPending} onClick={() => exchange.mutate()}>
              {t('OK')}
            </button>
          )}
        </p>
      }
    >
      <h5>
        <Icon name="right-left" /> {t('swap_entry')}
      </h5>
      {refusal ? (
        <div className="alert alert-danger" role="alert">
          {t(refusal.message, refusal instanceof ApiError ? refusal.params : {})}
        </div>
      ) : (
        data && (
          <>
            <p>
              <strong>{t('swap_entry_confirm')}</strong>
            </p>
            <BeforeAfter booking={data.booking} />
            <p>
              <strong>{t('swap_entry_confirm1')}</strong>
            </p>
            <BeforeAfter booking={data.other} />
          </>
        )
      )}
    </Dialog>
  );
}
