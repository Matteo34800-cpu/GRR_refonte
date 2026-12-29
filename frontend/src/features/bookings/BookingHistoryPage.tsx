import { Fragment } from 'react';
import { useNavigate, useSearchParams } from 'react-router';

import { useI18n } from '../../shared/i18n/i18n';
import { BbText } from '../../shared/text/BbText';
import { Icon } from '../../shared/ui/Dropdown';
import { useBooking, useBookingHistory, type BookingDetails, type HistoryEntry } from './api';
import { ErrorMessage, PersonName } from './BookingSheet';
import { useBookingFormat } from './format';
import './history.css';

const icons: Record<NonNullable<HistoryEntry['action']>, { name: string; color: string }> = {
  created: { name: 'plus', color: 'green' },
  changed: { name: 'edit', color: 'orange' },
  moderated: { name: 'check', color: 'purple' },
  participation: { name: 'id-badge', color: 'blue' },
  deleted: { name: 'trash', color: 'red' },
  moved: { name: 'bars', color: 'orange' },
  borrowing: { name: 'key', color: 'orange' },
  mailSent: { name: 'envelope', color: 'green' },
  exchanged: { name: 'exchange', color: 'orange' },
};

const recipients = {
  administrator: 'mail_desc_dest_adm',
  beneficiary: 'mail_desc_dest_beneficiaire',
  manager: 'mail_desc_dest_gestionnaire',
};

export function BookingHistoryPage() {
  const [query] = useSearchParams();
  const id = Number(query.get('idresa'));
  const { data: booking, error: bookingError } = useBooking(id);
  const { data: history, error: historyError } = useBookingHistory(id);
  const error = bookingError ?? historyError;
  if (error) {
    return <ErrorMessage error={error} />;
  }
  return (
    booking &&
    history && (
      <div className="row">
        <div className="col col-md-12">
          <Summary booking={booking} />
        </div>
        <div className="col col-md-12">
          <Timeline entries={history.entries} />
          <div style={{ textAlign: 'center', marginTop: 30 }}>
            <BackButton className="btn btn-primary btn-lg" />
          </div>
        </div>
      </div>
    )
  );
}

function Summary({ booking }: { booking: BookingDetails }) {
  const { t } = useI18n();
  const format = useBookingFormat();
  const { id, title, beneficiary, creator, usesPeriods } = booking;
  return (
    <div className="box box-primary">
      <div className="box-header with-border">
        <h3 className="box-title">
          {t('entryid')}
          {id}
        </h3>
        <div className="box-tools pull-right">
          <BackButton className="btn btn-sm btn-default" />
        </div>
      </div>
      <div className="box-body no-padding">
        <table className="table table-striped">
          <tbody>
            <tr>
              <th>{title && <BbText text={title} />}</th>
              <th>
                {t('created_by')} <PersonName person={creator} />
              </th>
            </tr>
            <tr>
              <td>
                <p>
                  <BbText text={booking.description} />
                </p>
                <p>
                  {booking.area.name} / {booking.room.name}
                </p>
                <p>
                  {t('start_date')}
                  {t('deux_points')} {format.moment(booking.start, usesPeriods)}
                </p>
                <p>
                  {t('end_date')} {format.moment(booking.end, usesPeriods)}
                </p>
              </td>
              <td>
                <p>
                  {t('reservation_au_nom_de')}
                  <PersonName person={beneficiary ?? creator} />
                </p>
                {booking.isKeyGiven && <p>{t('clef')}</p>}
                {booking.isMailReceived && <p>{t('courrier')}</p>}
                {booking.isBorrowed && <p>{t('ressource_actuellement_empruntee')}</p>}
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  );
}

function Timeline({ entries }: { entries: HistoryEntry[] }) {
  const { t } = useI18n();
  return (
    <div className="timeline">
      {entries.map(({ at, action, login, detailsHtml, recipient, failed }, index) => {
        const day = at.slice(0, 10);
        const icon = action && icons[action];
        return (
          <Fragment key={index}>
            {day !== entries[index - 1]?.at.slice(0, 10) && (
              <div className="time-label">
                <span className="bg-info">{day.split('-').reverse().join('/')}</span>
              </div>
            )}
            <div className="timeline-item">
              {icon && <Icon name={icon.name} className={`bg-${failed ? 'red' : icon.color}`} />}
              <span className="time">
                <Icon name="clock" /> {at}
              </span>
              <h3 className="timeline-header">
                {recipient ? t(recipients[recipient]) : login} {failed && <small className="text-danger">{t('error')}</small>}
              </h3>
              <div className="timeline-body" dangerouslySetInnerHTML={{ __html: detailsHtml }} />
            </div>
          </Fragment>
        );
      })}
    </div>
  );
}

function BackButton({ className }: { className: string }) {
  const { t } = useI18n();
  const navigate = useNavigate();
  return (
    <button type="button" className={className} onClick={() => void navigate(-1)}>
      <Icon name="arrow-left" /> {t('back')}
    </button>
  );
}
