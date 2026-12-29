import { useI18n } from '../../../shared/i18n/i18n';
import { ConfirmationDialog } from './ConfirmationDialog';

interface Props {
  /** Ce qui va être supprimé. */
  name: string;
  onConfirm: () => void;
  onClose: () => void;
}

/** Demande confirmation avant une suppression. */
export function DeletionDialog({ name, ...actions }: Props) {
  const { t } = useI18n();
  return (
    <ConfirmationDialog title={t('confirm_del')} {...actions}>
      {t('confirm_del')} : {name}
    </ConfirmationDialog>
  );
}
