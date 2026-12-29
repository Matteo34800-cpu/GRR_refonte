import { useNavigate } from 'react-router';

import { useI18n } from '../../../shared/i18n/i18n';
import { FormRow, Select } from '../form/fields';
import { adminUrl } from '../menu';
import { usePageParams } from '../usePageParams';
import { useGrantPlaces } from './api';
import { GrantForms } from './GrantForms';

/** Gestionnaires d'une ressource, ou de toutes celles d'un domaine à la fois. */
export function RoomManagersPage() {
  const { t } = useI18n();
  const navigate = useNavigate();
  const { p_id_area: areaId, p_id_room: roomId } = usePageParams('p_id_area', 'p_id_room');
  const allRooms = useGrantPlaces('room-management');
  const areas = new Map(allRooms.flatMap(({ area }) => (area ? [[area.id, area.name] as const] : [])));
  const rooms = allRooms.filter(({ area }) => area?.id === areaId);
  const chosen = rooms.filter(({ id }) => id === roomId);
  const places = (chosen.length > 0 ? chosen : rooms).map(({ id }) => id);
  const url = (area: number | null, room: number | null = null) => `${adminUrl('admin_right')}${area === null ? '' : `&p_id_area=${area}`}${room === null ? '' : `&p_id_room=${room}`}`;

  return (
    <>
      <p>{t('admin_right_explain')}</p>
      <hr />
      <div className="row">
        <div className="col col-lg-6">
          <FormRow id="f_area" label={t('areas')} columns={[3, 9]}>
            <Select id="f_area" value={rooms.length > 0 ? areaId : null} onChange={(id) => void navigate(url(id))} choices={[[null, t('select')], ...areas]} />
          </FormRow>
        </div>
        <div className="col col-lg-6">
          <FormRow id="f_room" label={t('rooms')} columns={[3, 9]}>
            <Select id="f_room" value={chosen[0]?.id ?? null} onChange={(id) => void navigate(url(areaId, id))} choices={[[null, t('select_all')], ...rooms.map(({ id, name }) => [id, name] as const)]} />
          </FormRow>
        </div>
      </div>
      <hr />
      {places.length > 0 && <GrantForms key={places.join()} grant="room-management" places={places} />}
    </>
  );
}
