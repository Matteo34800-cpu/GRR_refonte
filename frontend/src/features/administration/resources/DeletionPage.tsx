import type { ReactNode } from 'react';
import { Link, useNavigate } from 'react-router';

import { api } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import { useBookingFormat } from '../../bookings/format';
import { useSave } from '../form/useSave';
import { adminUrl } from '../menu';
import { usePageParams } from '../usePageParams';
import { useRoomDeletion } from './api';

/** Confirme la suppression d'une ressource, ou d'un domaine quand il n'y a pas de « p_room ». */
export function DeletionPage() {
  const { p_room: roomId, p_id_area: areaId } = usePageParams('p_room', 'p_id_area');
  const listUrl = `${adminUrl('admin_room')}${areaId ? `&p_id_area=${areaId}` : ''}`;
  if (roomId) {
    return <RoomDeletion id={roomId} listUrl={listUrl} />;
  }
  return areaId && <AreaDeletion id={areaId} listUrl={listUrl} />;
}

function RoomDeletion({ id, listUrl }: { id: number; listUrl: string }) {
  const { t } = useI18n();
  const { moment } = useBookingFormat();
  const { name, bookings } = useRoomDeletion(id);
  return (
    <Confirmation path={`/admin/rooms/${id}`} name={name} cancelUrl={listUrl} nextUrl={listUrl}>
      {bookings.length > 0 && (
        <>
          {t('deletefollowing')} :
          <ul>
            {bookings.map(({ title, start, end }, index) => (
              <li key={index}>
                {title} ({moment(start)} -&gt; {moment(end)})
              </li>
            ))}
          </ul>
        </>
      )}
    </Confirmation>
  );
}

function AreaDeletion({ id, listUrl }: { id: number; listUrl: string }) {
  return <Confirmation path={`/admin/areas/${id}`} cancelUrl={listUrl} nextUrl={adminUrl('admin_room')} />;
}

function Confirmation({ path, name, cancelUrl, nextUrl, children }: { path: string; name?: string; cancelUrl: string; nextUrl: string; children?: ReactNode }) {
  const { t } = useI18n();
  const navigate = useNavigate();
  const remove = useSave(
    () => api.delete(path),
    () => navigate(nextUrl, { replace: true }),
  );
  return (
    <div className="alert alert-warning">
      <h4>
        <i className="icon fa fa-warning" /> {t('sure')} {name && <small>({name})</small>}
      </h4>
      {children}
      <div className="d-flex justify-content-between">
        <Link to={cancelUrl} className="btn btn-outline">
          {t('NO')}
        </Link>
        <button type="button" className="btn btn-danger" disabled={remove.isPending} onClick={() => remove.mutate()}>
          {t('YES')}
        </button>
      </div>
    </div>
  );
}
