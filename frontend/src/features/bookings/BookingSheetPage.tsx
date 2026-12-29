import type { MouseEvent } from 'react';
import { Link, useLocation, useNavigate, useSearchParams } from 'react-router';

import { useI18n } from '../../shared/i18n/i18n';
import { BookingSheet } from './BookingSheet';
import { usePlanningUrl } from './usePlanningUrl';

export function BookingSheetPage() {
  const { t } = useI18n();
  const [query] = useSearchParams();
  const navigate = useNavigate();
  const id = Number(query.get('id'));
  const page = query.get('page') ?? 'jour';
  const planningUrl = usePlanningUrl(id, page);
  const cameFromApp = useLocation().key !== 'default';

  /** Le planning quitté peut être différent de celui de l'adresse : une seule ressource, un autre jour… */
  function goBack(event?: MouseEvent) {
    event?.preventDefault();
    void (cameFromApp ? navigate(-1) : navigate(planningUrl, { replace: true }));
  }

  return (
    <div className="container">
      <div>
        <Link to={planningUrl} onClick={goBack}>
          {t('returnprev')}
        </Link>
      </div>
      <BookingSheet id={id} page={page} onDone={goBack} />
    </div>
  );
}
