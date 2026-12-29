import { useSuspenseQuery } from '@tanstack/react-query';
import { Fragment } from 'react';
import { Link } from 'react-router';

import { api } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import { Html } from '../../../shared/ui/Html';
import type { HistoryEntry } from '../../bookings/api';
import { HISTORY_ICONS, HISTORY_RECIPIENTS } from '../../bookings/history';
import { adminUrl } from '../menu';
import { usePageParams } from '../usePageParams';

interface LoggedBooking {
  id: number;
  title: string;
  description: string;
  creator: string;
  beneficiary: string;
  areaName: string;
  roomName: string;
  start: string;
  end: string;
  /** Null si la ressource n'a pas de clé. */
  isKeyGiven: boolean | null;
  isMailReceived: boolean;
  /** Null si la ressource ne s'emprunte pas. */
  borrowing: 'returned' | 'borrowed' | 'borrowedWithReminder' | null;
  maxParticipants: number;
  entries: HistoryEntry[];
}

const BORROWINGS = { returned: 'admin_log_resa_restituee', borrowed: 'admin_log_resa_empruntee', borrowedWithReminder: 'admin_log_resa_empruntee_retard' };

const day = (moment: string) => moment.slice(0, 10).split('-').reverse().join('/');
const time = (moment: string) => moment.slice(11);

export function BookingLogDetailPage() {
  const { t } = useI18n();
  const { p_idresa: id } = usePageParams('p_idresa');
  const { data: booking } = useSuspenseQuery({ queryKey: ['admin', 'booking-log', id], queryFn: () => api.get<LoggedBooking>(`/admin/booking-log/${id ?? 0}`) });
  return (
    <>
      <div className="card">
        <div className="card-header">
          <h3 className="card-title">
            <i className="fa fa-calendar-check" /> {t('admin_log_resa_numero')} {booking.id}
          </h3>
        </div>
        <div className="card-body">
          <table className="table table-striped">
            <tbody>
              <tr>
                <th>
                  {t('namebooker')} : {booking.title}
                </th>
                <th>
                  {t('createdby')} {booking.creator}
                </th>
              </tr>
              <tr>
                <td>
                  <p>{booking.description}</p>
                  <p>
                    {booking.areaName} / {booking.roomName}
                  </p>
                  <p>
                    {t('start_date')} : {day(booking.start)} {time(booking.start)}
                  </p>
                  <p>
                    {t('end_date')} {day(booking.end)} {time(booking.end)}
                  </p>
                </td>
                <td>
                  <p>
                    {t('sum_by_creator')} : {booking.beneficiary}
                  </p>
                  {booking.isKeyGiven !== null && (
                    <p>
                      {t('admin_log_resa_cle')} : {t(booking.isKeyGiven ? 'admin_log_resa_cle_empruntee' : 'admin_log_resa_cle_non_empruntee')}
                    </p>
                  )}
                  <p>
                    {t('courrier')} : {t(booking.isMailReceived ? 'YES' : 'NO')}
                  </p>
                  {booking.borrowing && (
                    <p>
                      {t('statut')} : {t(BORROWINGS[booking.borrowing])}
                    </p>
                  )}
                  <p>
                    {t('nb_participant_max')} : {booking.maxParticipants}
                  </p>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
      <div className="card">
        <div className="card-body">
          <Timeline entries={booking.entries} />
        </div>
      </div>
    </>
  );
}

function Timeline({ entries }: { entries: HistoryEntry[] }) {
  const { t } = useI18n();
  return (
    <div className="timeline">
      {entries.map(({ at, action, login, detailsHtml, recipient, failed, mailId }, index) => {
        const icon = action && HISTORY_ICONS[action];
        return (
          <Fragment key={index}>
            {day(at) !== day(entries[index - 1]?.at ?? '') && (
              <div className="time-label">
                <span className="bg-info">{day(at)}</span>
              </div>
            )}
            <div>
              {icon && <i className={`fa fa-${icon.name} bg-${failed ? 'red' : icon.color}`} />}
              <div className="timeline-item">
                <span className="time">
                  <i className="far fa-clock" /> {time(at)}
                </span>
                <h3 className="timeline-header">
                  {mailId === null ? (
                    <Link to={`${adminUrl('admin_user_modify')}&user_login=${encodeURIComponent(login)}`}>{login}</Link>
                  ) : (
                    <Link to={`${adminUrl('admin_view_emails')}&p_idlogmail=${mailId}`}>{t(recipient ? HISTORY_RECIPIENTS[recipient] : 'mail_message')}</Link>
                  )}{' '}
                  {failed && <small className="text-danger">{t('error')}</small>}
                </h3>
                <Html className="timeline-body" html={detailsHtml} />
              </div>
            </div>
          </Fragment>
        );
      })}
      <div>
        <i className="fas fa-clock bg-gray" />
      </div>
    </div>
  );
}
