import { useNavigate } from 'react-router';

import { useI18n } from '../../shared/i18n/i18n';
import { Icon } from '../../shared/ui/Dropdown';

/** Ouvre la version sans menu du planning, dans un nouvel onglet ou à la place du planning selon le réglage. */
export function PrintButton({ url, newWindow }: { url: string; newWindow: boolean }) {
  const { t } = useI18n();
  const navigate = useNavigate();
  const open = () => (newWindow ? void window.open(`${url}&pview=1`) : void navigate(`${url}&pview=1&precedent=1`));
  return (
    <button type="button" className="btn btn-default btn-xs" aria-label={t('ppreview')} onClick={open}>
      <Icon name="print" />
    </button>
  );
}
