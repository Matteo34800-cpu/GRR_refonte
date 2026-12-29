import { Link, useLocation, useRouteError } from 'react-router';

import { ApiError } from '../../shared/api/client';
import { shortDate, today } from '../../shared/date';
import { useI18n } from '../../shared/i18n/i18n';
import { Icon } from '../../shared/ui/Dropdown';
import { PageError } from '../../shared/ui/PageError';
import { useSession } from '../authentication/session';
import { usePlanningAddress } from './address';
import { PlanningLayout } from './PlanningLayout';
import { views, type PlanningView } from './views';

/** Un planning qu'on ne peut pas afficher : droits, dates hors limites, domaine vide… */
export function PlanningError() {
  const error = useRouteError();
  if (error instanceof ApiError && error.message === 'nobookings') {
    return <ClosedDate {...error.params} />;
  }
  return <PageError error={error} />;
}

/** Le menu reste affiché pour choisir une autre date. */
function ClosedDate(period: { from?: string | number; to?: string | number }) {
  const { t } = useI18n();
  const { pathname } = useLocation();
  const { selection, date } = usePlanningAddress();
  const asked = date ?? today();
  const page = pathname.slice(1);
  const view = page in views ? (page as PlanningView) : 'jour';
  return (
    <PlanningLayout view={view} date={asked} room={Number(selection.get('room')) || null}>
      {() => (
        <div className="center" role="alert">
          <h2>
            {t('nobookings')} {shortDate(asked)}
          </h2>
          <OpenDates {...period} />
        </div>
      )}
    </PlanningLayout>
  );
}

function OpenDates({ from, to }: { from?: string | number; to?: string | number }) {
  const { t } = useI18n();
  const { administrate } = useSession().permissions;
  return (
    <>
      <p>
        {t('begin_bookings')}
        <b>{from}</b>
      </p>
      <p>
        {t('end_bookings')}
        <b>{to}</b>
      </p>
      {administrate && (
        <div className="alert alert-info d-inline-block">
          <p className="mb-2">{t('nobookings_admin_explain')}</p>
          <Link className="btn btn-primary btn-sm" to="/admin/admin.php?p=admin_page_reservation" reloadDocument>
            <Icon name="calendar-plus" /> {t('nobookings_admin_ouvrir')}
          </Link>
        </div>
      )}
    </>
  );
}
