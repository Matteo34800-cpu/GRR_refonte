import { useState } from 'react';
import { Link } from 'react-router';

import { ApiError } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import { Icon } from '../../../shared/ui/Dropdown';
import { ErrorMessage } from '../../../shared/ui/ErrorMessage';
import { SuccessMessage } from '../../../shared/ui/SuccessMessage';
import { PendingRequests } from '../../booking-requests/PendingRequests';
import { useBookingFormat } from '../format';
import { useDecision, usePendingBookings, type PendingBooking } from './api';

/** Demandes de réservation et réservations que la personne peut accepter ou refuser. */
export function ModerationPage() {
  const { data, error } = usePendingBookings();
  const decision = useDecision();
  if (error instanceof ApiError && error.isForbidden) {
    return (
      <div className="alert alert-danger" role="alert">
        Accès réservé
      </div>
    );
  }
  if (error) {
    return <ErrorMessage error={error} />;
  }
  return (
    <div id="container">
      {decision.error && <ErrorMessage error={decision.error} />}
      {decision.data && (
        <SuccessMessage>
          {decision.data.moderated} modération(s) {decision.variables.isAccepted ? 'acceptée(s)' : 'refusée(s)'}
        </SuccessMessage>
      )}
      {data && <PendingRequests />}
      {data && data.bookings.length > 0 && (
        <PendingBookings
          bookings={data.bookings}
          showsSites={data.showsSites}
          isSaving={decision.isPending}
          onDecide={(bookingIds, isAccepted) => decision.mutate({ bookingIds, isAccepted })}
        />
      )}
    </div>
  );
}

interface Props {
  bookings: PendingBooking[];
  showsSites: boolean;
  isSaving: boolean;
  onDecide: (ids: number[], isAccepted: boolean) => void;
}

function PendingBookings({ bookings, showsSites, isSaving, onDecide }: Props) {
  const { t } = useI18n();
  const format = useBookingFormat();
  const [checkedIds, setCheckedIds] = useState<number[]>([]);
  // Une réservation cochée a pu être modérée par quelqu'un d'autre entre-temps
  const selected = bookings.map(({ id }) => id).filter((id) => checkedIds.includes(id));

  function decide(isAccepted: boolean) {
    if (selected.length === 0) {
      window.alert('Veuillez sélectionner au moins une réservation.');
    } else if (window.confirm(`Êtes-vous sûr de vouloir ${isAccepted ? 'accepter' : 'refuser'} ${selected.length} réservation(s) ?`)) {
      onDecide(selected, isAccepted);
    }
  }

  return (
    <div className="col col-md-12 col-sm-12 col-xs-12">
      <div className="card">
        <div className="card-header">
          <h3 className="card-title">
            <i className="fas fa-th mr-1" aria-hidden="true" /> {bookings.length} {t('admin_accueil_a_moderer')}
          </h3>
        </div>
        <div className="card-body">
          <table className="table table-condensed">
            <thead>
              <tr>
                <th style={{ width: 30 }}>
                  <input
                    type="checkbox"
                    title="Sélectionner tout"
                    checked={selected.length === bookings.length}
                    onChange={(event) => setCheckedIds(event.target.checked ? bookings.map(({ id }) => id) : [])}
                  />
                </th>
                <th>{t(showsSites ? 'site' : 'match_area')}</th>
                <th>{t('room')}</th>
                <th>{t('start_date')}</th>
                <th>{t('created_by')}</th>
                <th>{t('nom_beneficiaire')}</th>
                <th />
              </tr>
            </thead>
            <tbody>
              {bookings.map((booking) => {
                const start = format.moment(booking.start, booking.usesPeriods);
                return (
                  <tr key={booking.id}>
                    <td>
                      <input
                        type="checkbox"
                        aria-label={`${booking.room}, ${start}`}
                        checked={selected.includes(booking.id)}
                        onChange={(event) => setCheckedIds(event.target.checked ? [...selected, booking.id] : selected.filter((id) => id !== booking.id))}
                      />
                    </td>
                    <td>{booking.place}</td>
                    <td>{booking.room}</td>
                    <td>{start}</td>
                    <td>{booking.creator}</td>
                    <td>{booking.beneficiary}</td>
                    <td>
                      <Link to={`/vuereservation?id=${booking.id}`} aria-label={t('entry')}>
                        <Icon name="eye" />
                      </Link>
                    </td>
                  </tr>
                );
              })}
            </tbody>
          </table>
          <div className="form-group mt-3">
            <button type="button" className="btn btn-success" disabled={isSaving} onClick={() => decide(true)}>
              <i className="fas fa-check mr-1" aria-hidden="true" /> Accepter sélection
            </button>{' '}
            <button type="button" className="btn btn-danger" disabled={isSaving} onClick={() => decide(false)}>
              <i className="fas fa-times mr-1" aria-hidden="true" /> Refuser sélection
            </button>
          </div>
        </div>
      </div>
    </div>
  );
}
