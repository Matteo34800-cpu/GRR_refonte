import { useSuspenseQuery } from '@tanstack/react-query';
import { Link } from 'react-router';

import { api } from '../../../shared/api/client';
import { displayMoment } from '../../../shared/date';
import { useI18n } from '../../../shared/i18n/i18n';
import type { Column } from '../../../shared/ui/table/columns';
import { DataTable } from '../../../shared/ui/table/DataTable';
import { adminUrl } from '../menu';

interface LoggedBooking {
  id: number;
  start: string;
  end: string;
  title: string;
  isDeleted: boolean;
}

/** Toutes les réservations, même supprimées. */
export function BookingLogPage() {
  const { t } = useI18n();
  const { data: bookings } = useSuspenseQuery({ queryKey: ['admin', 'booking-log'], queryFn: () => api.get<LoggedBooking[]>('/admin/booking-log') });
  const columns: Column<LoggedBooking>[] = [
    { title: t('admin_log_resa_numero'), text: ({ id }) => String(id), sortBy: ({ id }) => id },
    { title: t('admin_log_resa_debut'), text: ({ start }) => displayMoment(start), sortBy: ({ start }) => start },
    { title: t('fin_reservation'), text: ({ end }) => displayMoment(end), sortBy: ({ end }) => end },
    {
      title: t('name'),
      text: ({ title }) => title,
      render: ({ title, isDeleted }) => (
        <>
          {title} {isDeleted && <i className="fa fa-trash" title={t('reservations_supprimes')} />}
        </>
      ),
    },
    {
      title: t('admin_log_resa_detail'),
      isControl: true,
      text: () => '',
      render: ({ id }) => (
        <Link className="btn btn-info btn-sm" to={`${adminUrl('admin_log_resa')}&p_idresa=${id}`} aria-label={`${t('admin_log_resa_detail')} ${id}`}>
          <i className="fa fa-search" />
        </Link>
      ),
    },
  ];
  return (
    <div className="card">
      <div className="card-body">
        <DataTable columns={columns} rows={bookings} rowKey={({ id }) => id} initialPageSize={25} />
      </div>
    </div>
  );
}
