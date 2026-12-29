import { useLocation, useNavigate, useRouteError } from 'react-router';

import { ApiError } from '../../shared/api/client';
import { dateParts, today, type CalendarDate } from '../../shared/date';
import { useI18n } from '../../shared/i18n/i18n';
import { Icon } from '../../shared/ui/Dropdown';
import { useSession } from '../authentication/session';
import { usePlanningAddress } from './address';
import { PlanningLayout } from './PlanningLayout';
import { views, type PlanningView } from './views';

/** Un planning qu'on ne peut pas afficher : droits, dates hors limites, domaine vide… */
export function PlanningError() {
  const error = useRouteError();
  const { t } = useI18n();
  const navigate = useNavigate();
  const { message, params } = error instanceof ApiError ? error : { message: String(error), params: {} };

  if (message === 'nobookings') {
    return <ClosedDate {...params} />;
  }
  return (
    <div className="center" role="alert">
      <h2>{t(message, params)}</h2>
      <p>
        <button type="button" className="btn btn-default" onClick={() => void navigate(-1)}>
          {t('returnprev')}
        </button>
      </p>
    </div>
  );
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

function shortDate(date: CalendarDate): string {
  const { year, month, day } = dateParts(date);
  return [String(day).padStart(2, '0'), String(month).padStart(2, '0'), year].join('/');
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
          <a className="btn btn-primary btn-sm" href="/admin/admin.php?p=admin_page_reservation">
            <Icon name="calendar-plus" /> {t('nobookings_admin_ouvrir')}
          </a>
        </div>
      )}
    </>
  );
}
