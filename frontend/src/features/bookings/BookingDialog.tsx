import { useI18n } from '../../shared/i18n/i18n';
import { Dialog } from '../../shared/ui/Dialog';
import { BookingSheet } from './BookingSheet';

export function BookingDialog({ id, page, onClose }: { id: number; page: string; onClose: () => void }) {
  const { t } = useI18n();
  return (
    <Dialog label={t('entry')} onClose={onClose}>
      <BookingSheet id={id} page={page} onDeleted={onClose} />
    </Dialog>
  );
}
