import { useI18n } from '../../shared/i18n/i18n';

export function LoggedOutPage() {
  const { t } = useI18n();
  return (
    <div className="center">
      <h1>{t('msg_logout1')}</h1>
      <br />
      <a href="/login">{t('msg_logout3')}</a>
    </div>
  );
}
