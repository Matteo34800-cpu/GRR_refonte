import { useSearchParams } from 'react-router';

import { useI18n } from '../../shared/i18n/i18n';
import { ErrorMessage } from '../../shared/ui/ErrorMessage';
import { Html } from '../../shared/ui/Html';
import { useRoomSheet, type RoomSheet } from './api';
import { RoomPictures } from './RoomPictures';

const centered = { textAlign: 'center' } as const;

/** Fiche d'une ressource, ouverte dans une petite fenêtre sans le bandeau. */
export function RoomSheetPage() {
  const [query] = useSearchParams();
  const { data, error } = useRoomSheet(Number(query.get('id_room')));
  return (
    <div id="container">
      {error && <ErrorMessage error={error} />}
      {data && <Sheet room={data} />}
    </div>
  );
}

function Sheet({ room }: { room: RoomSheet }) {
  const { t } = useI18n();
  return (
    <>
      <h3 style={centered}>
        {t('room')}
        {t('deux_points')} {room.name}
      </h3>
      <h3 style={centered}>
        ({room.area.name}
        {room.area.isRestricted && ` - ${t('access')}`})
      </h3>
      {!room.isAvailable && (
        <h2 style={centered}>
          <span className="avertissement">{t('ressource_temporairement_indisponible')}</span>
        </h2>
      )}
      {room.description && (
        <>
          <h3>{t('description')}</h3>
          <p>{room.description}</p>
        </>
      )}
      {room.commentHtml && (
        <>
          <h3>{t('match_descr')}</h3>
          <Html html={room.commentHtml} />
        </>
      )}
      {room.capacity > 0 && (
        <h3>
          {t('capacity_2')} {room.capacity}
        </h3>
      )}
      {room.maxBookings !== null && (
        <p>
          {t('msg_max_booking')}
          {t('deux_points')} {room.maxBookings}
        </p>
      )}
      {room.maxAreaBookings !== null && (
        <p>
          {t('msg_max_booking_area')}
          {t('deux_points')} {room.maxAreaBookings}
        </p>
      )}
      {room.maxDaysAhead !== null && (
        <p>
          {t('delais_max_resa_room_2')} <b>{room.maxDaysAhead}</b>
        </p>
      )}
      {room.minMinutesAhead !== 0 && (
        <p>
          {t('delais_min_resa_room_2')} <b>{room.minMinutesAhead}</b>
        </p>
      )}
      <div style={{ ...centered, marginTop: 30 }}>
        {room.pictures.length > 0 ? (
          <>
            <b>
              {t('Image_de_la_ressource')}
              {t('deux_points')}
            </b>
            <br />
            <RoomPictures urls={room.pictures} />
          </>
        ) : (
          <b>{t('Pas_image_disponible')}</b>
        )}
      </div>
    </>
  );
}
