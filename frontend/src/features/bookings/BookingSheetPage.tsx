import type { MouseEvent } from 'react';
import { Link, useLocation, useNavigate, useSearchParams } from 'react-router';

import { today } from '../../shared/date';
import { useI18n } from '../../shared/i18n/i18n';
import { dayUrl, usePlanningAddress } from '../planning/address';
import { isRoomView, type PlanningView } from '../planning/views';
import { useBooking } from './api';
import { BookingSheet } from './BookingSheet';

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
      <BookingSheet id={id} page={page} onDeleted={goBack} />
    </div>
  );
}

function usePlanningUrl(id: number, page: string): string {
  const { date } = usePlanningAddress();
  const { data: booking } = useBooking(id);
  if (!booking) {
    return '/';
  }
  const target: Record<string, number> = isRoomView(page as PlanningView) ? { room: booking.room.id } : { area: booking.area.id };
  return dayUrl(page, date ?? booking.start.date ?? today(), target);
}
