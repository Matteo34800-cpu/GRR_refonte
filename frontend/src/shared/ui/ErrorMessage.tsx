import { ApiError } from '../api/client';
import { useI18n } from '../i18n/i18n';

export function ErrorMessage({ error }: { error: Error }) {
  const { t } = useI18n();
  return (
    <div className="alert alert-danger" role="alert">
      {t(error.message, error instanceof ApiError ? error.params : {})}
    </div>
  );
}
