import { useState, type SubmitEvent } from 'react';

import { useI18n } from '../../shared/i18n/i18n';
import { ErrorMessage } from '../../shared/ui/ErrorMessage';
import { SuccessMessage } from '../../shared/ui/SuccessMessage';
import { useBookingFormat } from '../bookings/format';
import { usePendingRequests, useRequestDecision, type PendingRequest, type RequestDecision } from './api';

/** Demandes de réservation à accepter ou à refuser. Elles n'apparaissent pas dans les plannings. */
export function PendingRequests() {
  const { t } = useI18n();
  const { data } = usePendingRequests();
  const decision = useRequestDecision();
  if (!data) {
    return null;
  }
  const { requests } = data;
  return (
    <>
      {decision.error && <ErrorMessage error={decision.error} />}
      {decision.isSuccess && <SuccessMessage>{t(decision.variables.isAccepted ? 'demande_resa_validee' : 'demande_resa_refusee')}</SuccessMessage>}
      <div className="col col-md-12 col-sm-12 col-xs-12">
        <div className="card">
          <div className="card-header">
            <h3 className="card-title">
              <i className="fas fa-envelope-open-text mr-1" aria-hidden="true" /> {requests.length} {t('demande_resa_titre')}
            </h3>
          </div>
          <div className="card-body">
            {requests.length === 0 ? (
              <p className="text-muted mb-0">{t('demande_resa_aucune')}</p>
            ) : (
              <>
                <p className="text-muted small">
                  <i className="fas fa-info-circle" aria-hidden="true" /> {t('demande_resa_explication')}
                </p>
                <table className="table table-condensed">
                  <thead>
                    <tr>
                      <th>{t('demande_resa_demandeur')}</th>
                      <th>{t('room')}</th>
                      <th>{t('demande_resa_creneau')}</th>
                      <th>{t('demande_resa_sujet')}</th>
                      <th style={{ width: '1%' }} />
                    </tr>
                  </thead>
                  <tbody>
                    {requests.map((request) => (
                      <RequestRow key={request.id} request={request} isSaving={decision.isPending} onDecide={decision.mutate} />
                    ))}
                  </tbody>
                </table>
              </>
            )}
          </div>
        </div>
      </div>
    </>
  );
}

function RequestRow({ request, isSaving, onDecide }: { request: PendingRequest; isSaving: boolean; onDecide: (decision: RequestDecision) => void }) {
  const { t } = useI18n();
  const format = useBookingFormat();
  const [isRefusing, setIsRefusing] = useState(false);
  const [reason, setReason] = useState('');
  const { id, requester, isPlaceTaken } = request;

  function accept() {
    if (window.confirm(t('demande_resa_confirmer_validation'))) {
      onDecide({ id, isAccepted: true });
    }
  }

  function refuse(event: SubmitEvent) {
    event.preventDefault();
    if (window.confirm(t('demande_resa_confirmer_refus'))) {
      onDecide({ id, isAccepted: false, reason });
    }
  }

  return (
    <tr>
      <td>
        {requester.name}
        <br />
        <small>
          <a href={`mailto:${requester.email}`}>{requester.email}</a>
          {requester.phone && (
            <>
              <br />
              {requester.phone}
            </>
          )}
        </small>
        <br />
        <small className="text-muted">
          {t('demande_resa_recue_le')} {format.moment(request.received)}
        </small>
      </td>
      <td>
        {request.room}
        <br />
        <small className="text-muted">{request.area}</small>
      </td>
      <td>
        {format.moment(request.start)}
        <br />
        {format.moment(request.end)}
        {isPlaceTaken && (
          <>
            <br />
            <span className="badge badge-danger">
              <i className="fas fa-exclamation-triangle" aria-hidden="true" /> {t('demande_resa_creneau_occupe')}
            </span>
          </>
        )}
      </td>
      <td style={{ whiteSpace: 'pre-line' }}>{request.subject}</td>
      <td className="text-nowrap">
        <button type="button" className="btn btn-success btn-sm" disabled={isPlaceTaken || isSaving} title={isPlaceTaken ? t('demande_resa_creneau_occupe') : undefined} onClick={accept}>
          <i className="fas fa-check mr-1" aria-hidden="true" /> {t('demande_resa_valider')}
        </button>{' '}
        <button type="button" className="btn btn-danger btn-sm" aria-expanded={isRefusing} onClick={() => setIsRefusing(!isRefusing)}>
          <i className="fas fa-times mr-1" aria-hidden="true" /> {t('demande_resa_refuser')}
        </button>
        {isRefusing && (
          <form className="mt-2" onSubmit={refuse}>
            <textarea
              className="form-control form-control-sm mb-1"
              rows={2}
              placeholder={t('demande_resa_motif')}
              aria-label={t('demande_resa_motif')}
              value={reason}
              onChange={(event) => setReason(event.target.value)}
            />
            <button type="submit" className="btn btn-danger btn-sm" disabled={isSaving}>
              {t('demande_resa_confirmer_refus_bouton')}
            </button>
          </form>
        )}
      </td>
    </tr>
  );
}
