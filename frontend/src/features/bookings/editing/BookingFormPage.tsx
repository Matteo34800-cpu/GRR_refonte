import { useLocation, useNavigate, useSearchParams } from 'react-router';

import { NotPortedPage } from '../../../app/NotPortedPage';
import { calendarDate, today } from '../../../shared/date';
import { useI18n } from '../../../shared/i18n/i18n';
import { dayUrl } from '../../planning/address';
import { useBookingForm, type BookingValues } from './api';
import { BookingForm } from './BookingForm';
import { selection } from './values';

/** Création, modification ou copie d'une réservation, selon les paramètres de l'adresse. */
export function BookingFormPage() {
  const { t } = useI18n();
  const [query] = useSearchParams();
  const navigate = useNavigate();
  const cameFromApp = useLocation().key !== 'default';
  const { data: form, error } = useBookingForm(formQuery(query));
  const page = query.get('page') ?? 'jour';

  // La modification d'une série viendra avec la périodicité
  if (query.get('edit_type') === 'series') {
    return <NotPortedPage />;
  }
  if (error) {
    return (
      <div className="alert alert-danger" role="alert">
        {t(error.message)}
      </div>
    );
  }
  if (!form) {
    return null;
  }

  /** Planning d'où l'on vient, au jour et à la ressource de la réservation enregistrée. */
  function planningUrl({ roomIds, start }: Pick<BookingValues, 'roomIds' | 'start'>): string {
    const { area, room } = selection(form!, roomIds);
    const showsOneRoom = query.get('room_back') !== '0' && !page.endsWith('_all');
    return dayUrl(page, start.date, { area: area.id, ...(showsOneRoom ? { room: room.id } : {}) });
  }

  return (
    <BookingForm
      key={query.toString()}
      form={form}
      onSaved={(values) => void navigate(planningUrl(values))}
      onCancel={() => void (cameFromApp ? navigate(-1) : navigate(planningUrl(form.values)))}
    />
  );
}

/** Traduit les paramètres des anciens liens pour l'API. */
function formQuery(query: URLSearchParams): URLSearchParams {
  const id = query.get('id');
  if (id && id !== '0') {
    return new URLSearchParams({ booking: id, ...(query.has('copier') ? { copy: '1' } : {}) });
  }
  const [year, month, day] = ['year', 'month', 'day'].map((name) => Number(query.get(name)));
  const hour = query.get('hour');
  const period = query.get('period');
  return new URLSearchParams({
    room: query.get('room') ?? '',
    date: year && month ? calendarDate(year, month, day || 1) : today(),
    ...(hour ? { time: `${hour}:${(query.get('minute') ?? '0').padStart(2, '0')}` } : {}),
    ...(period ? { period } : {}),
  });
}
