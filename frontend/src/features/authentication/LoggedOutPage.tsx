import { Link } from 'react-router';

import { useI18n } from '../../shared/i18n/i18n';

export function LoggedOutPage() {
  const { t } = useI18n();
  return (
    <div className="center">
      <h1>{t('msg_logout1')}</h1>
      <br />
      <Link to="/login" reloadDocument>{t('msg_logout3')}</Link>
    </div>
  );
}
