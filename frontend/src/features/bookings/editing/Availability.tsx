import { Link } from 'react-router';

import type { ApiError } from '../../../shared/api/client';
import { longDate } from '../../../shared/date';
import { useI18n } from '../../../shared/i18n/i18n';
import { dayUrl } from '../../planning/address';
import { useBookingFormat } from '../format';
import type { ConflictDetails } from './api';

interface Props {
  isPending: boolean;
  isFree: boolean;
  error: ApiError | null;
  /** Enregistre malgré les conflits. Absent tant que l'enregistrement n'a pas été refusé. */
  onOverride?: ((policy: 'delete' | 'skip') => void) | undefined;
  /** Dans une série, on peut aussi ne pas poser les réservations qui gênent. */
  canSkip: boolean;
}

/** Dit, au-dessus des boutons, si la réservation peut être enregistrée et sinon pourquoi. */
export function Availability({ isPending, isFree, error, onOverride, canSkip }: Props) {
  const { t } = useI18n();
  return (
    <div id="verification_resa" aria-live="polite">
      {isPending ? (
        <div className="alert alert-light border py-2 mb-2">
          <span className="spinner-border spinner-border-sm me-2" aria-hidden="true" />
          {t('verif_resa_encours')}
        </div>
      ) : isFree ? (
        <div className="alert alert-success py-2 mb-2">
          <i className="fas fa-circle-check me-1" aria-hidden="true" /> {t('verif_resa_ok')}
        </div>
      ) : (
        error && <Refusal error={error} onOverride={onOverride} canSkip={canSkip} />
      )}
    </div>
  );
}

function Refusal({ error, onOverride, canSkip }: Pick<Props, 'onOverride' | 'canSkip'> & { error: ApiError }) {
  const { t } = useI18n();
  const conflicts = error.status === 409 ? (error.details as ConflictDetails) : null;
  return (
    <div className={`alert ${conflicts ? 'alert-warning' : 'alert-danger'} py-2 mb-2`}>
      <strong>
        <i className="fas fa-triangle-exclamation me-1" aria-hidden="true" /> {t(error.message)}
      </strong>
      <Explanation error={error} />
      {conflicts && <ConflictList {...conflicts} />}
      {onOverride ? (
        <>
          <button type="button" className="btn btn-danger mt-1 override-conflicts" onClick={() => onOverride('delete')}>
            {t('del_entry_in_conflict')}
          </button>
          {canSkip && (
            <button type="button" className="btn btn-success mt-1 override-conflicts" onClick={() => onOverride('skip')}>
              {t('skip_entry_in_conflict')}
            </button>
          )}
        </>
      ) : (
        conflicts?.canOverride && <div className="mt-1 fst-italic">{t('verif_resa_conflit_gestionnaire')}</div>
      )}
    </div>
  );
}

function Explanation({ error: { message, params } }: { error: ApiError }) {
  const { t, locale } = useI18n();
  const date = (name: string) => longDate(String(params[name]), locale);
  switch (message) {
    case 'booking_in_past':
      return <div className="mt-1">{t('booking_in_past_explain')}</div>;
    case 'error_duree_max_periodicite':
      return (
        <div className="mt-1">
          {t('duree_max_periodicite_2')} {params.days} {t('days')}
        </div>
      );
    case 'is_not_numeric':
      return <div className="mt-1">{params.field}</div>;
    case 'nobookings':
      return (
        <div className="mt-1">
          {date('date')}
          <br />
          {t('begin_bookings')} <b>{date('first')}</b>
          <br />
          {t('end_bookings')} <b>{date('last')}</b>
        </div>
      );
    default:
      return null;
  }
}

/** Les liens s'ouvrent dans un autre onglet, pour ne pas perdre la saisie. */
function ConflictList({ conflicts }: ConflictDetails) {
  const { t } = useI18n();
  const format = useBookingFormat();
  const link = (url: string, text: string) => (
    <Link to={url} target="_blank" rel="noopener">
      {text}
    </Link>
  );
  return (
    <div className="mt-1">
      {t('conflict')}
      <ul>
        {conflicts.map(({ id, title, start, roomId, areaId }, index) => (
          <li key={index}>
            {id !== null && link(`/vuereservation?id=${id}`, title || `#${id}`)} ({format.moment(start)}) (
            {link(dayUrl('jour', start.date, { area: areaId }), t('viewday'))} | {link(dayUrl('semaine', start.date, { room: roomId }), t('viewweek'))} |{' '}
            {link(dayUrl('mois', start.date, { room: roomId }), t('viewmonth'))})
          </li>
        ))}
      </ul>
    </div>
  );
}
