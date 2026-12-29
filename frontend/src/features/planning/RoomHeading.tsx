import { useState } from 'react';
import { Link, useNavigate } from 'react-router';

import type { CalendarDate } from '../../shared/date';
import { useI18n } from '../../shared/i18n/i18n';
import { Icon } from '../../shared/ui/Dropdown';
import { dayUrl } from './address';
import type { PlannedRoom } from './api';

/** En-tête d'une colonne : le nom de la ressource ouvre l'accès à sa semaine et à son mois. */
export function RoomHeading({ room, date, isPrinted }: { room: PlannedRoom; date: CalendarDate; isPrinted: boolean }) {
  const { t } = useI18n();
  const navigate = useNavigate();
  const [showsViews, setShowsViews] = useState(false);

  if (isPrinted) {
    return <span className="lienPlanning planning-room-name">{room.name}</span>;
  }
  return (
    <>
      <button type="button" className="lienPlanning planning-room-name" aria-expanded={showsViews} onClick={() => setShowsViews(!showsViews)}>
        {room.name}
      </button>
      <RoomDetails room={room} />
      {showsViews && (
        <span>
          {(['week', 'month'] as const).map((period) => (
            <input
              key={period}
              type="button"
              className="btn btn-default btn-xs"
              title={t(`see_${period}_for_this_room`)}
              value={t(period)}
              onClick={() => void navigate(dayUrl(period === 'week' ? 'semaine' : 'mois', date, { room: room.id }))}
            />
          ))}
        </span>
      )}
    </>
  );
}

function RoomDetails({ room }: { room: PlannedRoom }) {
  return (
    <>
      {room.description && (
        <>
          <br />
          {room.description}
        </>
      )}
      {room.capacity > 0 && (
        <>
          <br />
          <span className="small">
            <RoomCapacity capacity={room.capacity} />
          </span>
        </>
      )}
      <RoomStatus room={room} />
    </>
  );
}

export function RoomCapacity({ capacity }: { capacity: number }) {
  const { t } = useI18n();
  return capacity > 0 && `(${capacity} ${t(capacity > 1 ? 'number_max2' : 'number_max')})`;
}

/** Disponibilité, modération, commentaire et liens d'une ressource. */
export function RoomStatus({ room }: { room: PlannedRoom }) {
  const { t } = useI18n();
  return (
    <>
      {!room.isAvailable && (
        <>
          <br />
          <span className="texte_ress_tempo_indispo">{t('ressource_temporairement_indisponible')}</span>
        </>
      )}
      {room.isModerated && (
        <>
          <br />
          <span className="texte_ress_moderee">{t('reservations_moderees')}</span>
        </>
      )}
      {room.commentHtml && <div dangerouslySetInnerHTML={{ __html: room.commentHtml }} />}
      <br />
      <RoomLinks room={room} />
    </>
  );
}

/** Fiche, configuration, et réservation en cours si la ressource est empruntée. */
export function RoomLinks({ room }: { room: PlannedRoom }) {
  const { t } = useI18n();
  return (
    <>
      {room.canOpenSheet && (
        <>
          <a href={`/ressourcefiche?id_room=${room.id}`} target="_blank" rel="noreferrer" title={t('fiche_ressource')}>
            <Icon name="magnifying-glass" />
          </a>{' '}
        </>
      )}
      {room.canConfigure && (
        <a href={`/admin/admin.php?p=admin_edit_ressource&p_room=${room.id}&p_action=3`} title={t('editroom')}>
          <Icon name="gear" />
        </a>
      )}
      {room.borrowedBooking !== null && (
        <Link to={`/vuereservation?id=${room.borrowedBooking}`} style={{ color: 'red' }} title={t('reservation_en_cours')}>
          <Icon name="hand" className="icone" />
        </Link>
      )}
    </>
  );
}
