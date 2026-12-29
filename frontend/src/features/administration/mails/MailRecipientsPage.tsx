import { useSuspenseQuery } from '@tanstack/react-query';
import { useState } from 'react';
import { useNavigate } from 'react-router';

import { api } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import { Card } from '../form/Card';
import { DeletionDialog } from '../form/DeletionDialog';
import { FormRow, Select, type Choices } from '../form/fields';
import { useSave } from '../form/useSave';
import { adminUrl } from '../menu';
import { usePageParams } from '../usePageParams';

interface Recipients {
  isServerEnabled: boolean;
  isAutomatic: boolean;
  alwaysConfirms: boolean;
  canChangeSettings: boolean;
  areas: { id: number; name: string; rooms: { id: number; name: string; description: string }[] }[];
}

interface Follower {
  login: string;
  lastName: string;
  firstName: string;
  onEachBooking: boolean;
  weekly: boolean;
}

interface RoomFollowers {
  followers: Follower[];
  candidates: { login: string; name: string }[];
}

/** Qui reçoit les mails automatiques, en plus des bénéficiaires et des gestionnaires. */
export function MailRecipientsPage() {
  const { t } = useI18n();
  const navigate = useNavigate();
  const { p_id_area: areaId, p_room: roomId } = usePageParams('p_id_area', 'p_room');
  const { data } = useSuspenseQuery({ queryKey: ['admin', 'mail-recipients'], queryFn: () => api.get<Recipients>('/admin/mail-recipients') });
  const area = data.areas.find(({ id, rooms }) => (roomId === null ? id === areaId : rooms.some((room) => room.id === roomId)));
  const room = area?.rooms.find(({ id }) => id === roomId);
  const none = [null, t('select')] as const;
  const open = (area: number | null, room: number | null = null) => void navigate(`${adminUrl('admin_email_manager')}${area === null ? '' : `&p_id_area=${area}`}${room === null ? '' : `&p_room=${room}`}`);
  const areaChoices: Choices<number | null> = [none, ...data.areas.map(({ id, name }) => [id, name] as const)];
  const roomChoices: Choices<number | null> = [none, ...(area?.rooms ?? []).map(({ id, name, description }) => [id, description ? `${name} - ${description}` : name] as const)];

  return (
    <>
      {!data.isServerEnabled && <div className="callout callout-danger">{t('attention_mail_desactive')}</div>}
      {!data.isAutomatic && <div className="callout callout-danger">{t('attention_mail_automatique_desactive')}</div>}
      <Confirmations {...data} />
      <Card title={t('mail_user_list')} icon="users">
        <p>{t('explain_automatic_mail2')}</p>
        <FormRow id="p_id_area" label={t('areas')} columns={[3, 9]}>
          <Select id="p_id_area" value={area?.id ?? null} onChange={(id) => open(id)} choices={areaChoices} />
        </FormRow>
        <FormRow id="p_room" label={t('rooms')} columns={[3, 9]}>
          <Select id="p_room" isDisabled={!area} value={room?.id ?? null} onChange={(id) => open(area?.id ?? null, id)} choices={roomChoices} />
        </FormRow>
        {!room && <div className="callout callout-info mb-0">{t(area ? 'no_room' : 'no_area')}</div>}
        {room && <Followers key={room.id} roomId={room.id} />}
      </Card>
    </>
  );
}

function Confirmations({ alwaysConfirms, canChangeSettings }: Recipients) {
  const { t } = useI18n();
  const [isChecked, setIsChecked] = useState(alwaysConfirms);
  const save = useSave(() => api.put('/admin/mail-recipients', { alwaysConfirms: isChecked }));
  return (
    <form
      className="card card-primary card-outline"
      onSubmit={(event) => {
        event.preventDefault();
        save.mutate();
      }}
    >
      <div className="card-header">
        <h3 className="card-title">
          <i className="fa fa-envelope-open" /> {t('admin_email_manager')}
        </h3>
      </div>
      <div className="card-body">
        <p>{t('explain_automatic_mail3')}</p>
        <div className="form-check">
          <input type="checkbox" className="form-check-input" id="send_always_mail_to_creator" disabled={!canChangeSettings} checked={isChecked} onChange={(event) => setIsChecked(event.target.checked)} />
          <label className="form-check-label" htmlFor="send_always_mail_to_creator">
            {t('explain_automatic_mail1')}
          </label>
        </div>
      </div>
      {canChangeSettings && (
        <div className="card-footer text-center">
          <button type="submit" className="btn btn-primary" disabled={save.isPending}>
            <i className="fas fa-save" /> {t('save')}
          </button>
        </div>
      )}
    </form>
  );
}

function Followers({ roomId }: { roomId: number }) {
  const { t } = useI18n();
  const path = `/admin/mail-recipients/rooms/${roomId}`;
  const {
    data: { followers, candidates },
  } = useSuspenseQuery({ queryKey: ['admin', 'mail-recipients', roomId], queryFn: () => api.get<RoomFollowers>(path) });
  const [chosen, setChosen] = useState('');
  const [toRemove, setToRemove] = useState<Follower | null>(null);
  const pathOf = (login: string) => `${path}/${encodeURIComponent(login)}`;
  const add = useSave(
    () => api.post(path, { login: chosen }),
    () => setChosen(''),
    'add_user_succeed',
  );
  const change = useSave(({ login, onEachBooking, weekly }: Follower) => api.put(pathOf(login), { onEachBooking, weekly }));
  const remove = useSave((login: string) => api.delete(pathOf(login)), undefined, 'del_user_succeed');

  return (
    <>
      <hr />
      <form
        className="form-row align-items-center"
        onSubmit={(event) => {
          event.preventDefault();
          add.mutate();
        }}
      >
        <label className="col-sm-3 col-form-label" htmlFor="p_reg_admin_login">
          {t('add_user_to_list')}
        </label>
        <div className="col-sm-6">
          <select id="p_reg_admin_login" className="form-control" required value={chosen} onChange={(event) => setChosen(event.target.value)}>
            <option value="">{t('nobody')}</option>
            {candidates.map(({ login, name }) => (
              <option key={login} value={login}>
                {name}
              </option>
            ))}
          </select>
        </div>
        <div className="col-sm-3">
          <button type="submit" className="btn bg-green w-100" disabled={add.isPending}>
            <i className="icon fa fa-plus" /> {t('add')}
          </button>
        </div>
      </form>
      <hr />
      {followers.length === 0 ? (
        <div className="callout callout-info mb-0">{t('no_mail_user_list')}</div>
      ) : (
        <div className="table-responsive">
          <table className="table table-striped align-middle mb-0">
            <thead>
              <tr>
                <th>{t('login')}</th>
                <th>{t('last_name')}</th>
                <th>{t('first_name')}</th>
                <th className="text-center">{t('admin_email_manager_mail_resa')}</th>
                <th className="text-center">{t('admin_email_manager_mail_hebdo')}</th>
                <th>{t('action')}</th>
              </tr>
            </thead>
            <tbody>
              {followers.map((follower) => (
                <tr key={follower.login}>
                  <td>{follower.login}</td>
                  <td>{follower.lastName}</td>
                  <td>{follower.firstName}</td>
                  <td className="text-center">
                    <CellSwitch id={`mailresa-${follower.login}`} label={t('admin_email_manager_mail_resa')} value={follower.onEachBooking} onChange={(onEachBooking) => change.mutate({ ...follower, onEachBooking })} />
                  </td>
                  <td className="text-center">
                    <CellSwitch id={`mailhebdo-${follower.login}`} label={t('admin_email_manager_mail_hebdo')} value={follower.weekly} onChange={(weekly) => change.mutate({ ...follower, weekly })} />
                  </td>
                  <td>
                    <button type="button" className="btn btn-danger btn-sm" title={t('delete')} onClick={() => setToRemove(follower)}>
                      <i className="icon fa fa-trash" />
                    </button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
      {toRemove && <DeletionDialog name={`${toRemove.lastName} ${toRemove.firstName}`} onConfirm={() => remove.mutate(toRemove.login)} onClose={() => setToRemove(null)} />}
    </>
  );
}

function CellSwitch({ id, label, value, onChange }: { id: string; label: string; value: boolean; onChange: (value: boolean) => void }) {
  return (
    <div className="custom-control custom-switch">
      <input type="checkbox" className="custom-control-input" id={id} checked={value} onChange={(event) => onChange(event.target.checked)} />
      <label className="custom-control-label" htmlFor={id}>
        <span className="sr-only">{label}</span>
      </label>
    </div>
  );
}
