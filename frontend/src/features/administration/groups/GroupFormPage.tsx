import type { FormEvent } from 'react';
import { Link, useNavigate } from 'react-router';

import { api } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import { DualList } from '../form/DualList';
import { FormRow, Switch, TextField } from '../form/fields';
import { useForm } from '../form/useForm';
import { useSave } from '../form/useSave';
import { adminUrl } from '../menu';
import { Subtitle } from '../Subtitle';
import { usePageParams } from '../usePageParams';
import { useGroup, type GroupDetails, type GroupForm } from './api';

const BLANK: GroupDetails = { name: '', description: '', isArchived: false };

/** Modifie le groupe « p_idgroupe », ou en crée un. */
export function GroupFormPage() {
  const { t } = useI18n();
  const { p_idgroupe: id } = usePageParams('p_idgroupe');
  return (
    <>
      <Subtitle>{t(id ? 'change' : 'add')}</Subtitle>
      {id ? <ExistingGroup key={id} id={id} /> : <DetailsCard details={BLANK} />}
    </>
  );
}

function ExistingGroup({ id }: { id: number }) {
  const { name, description, isArchived, ...group } = useGroup(id);
  return (
    <>
      <DetailsCard id={id} details={{ name, description, isArchived }} />
      <MembersCard id={id} {...group} />
    </>
  );
}

function DetailsCard({ id, details }: { id?: number; details: GroupDetails }) {
  const { t } = useI18n();
  const navigate = useNavigate();
  const { values, bind, change } = useForm(details);
  const save = useSave(
    () => (id ? api.put<undefined>(`/admin/groups/${id}`, values) : api.post<{ id: number }>('/admin/groups', values)),
    // On reste sur le groupe créé, pour en choisir les membres
    (created) => created && navigate(`${adminUrl('admin_groupe_edit')}&p_idgroupe=${created.id}`, { replace: true }),
  );

  function submit(event: FormEvent) {
    event.preventDefault();
    save.mutate();
  }

  return (
    <form className="card" onSubmit={submit}>
      <div className="card-body">
        <TextField id="p_nom" label={t('name')} required maxLength={120} {...bind('name')} />
        <FormRow id="p_description" label={t('description')}>
          <textarea id="p_description" className="form-control" rows={3} value={values.description} onChange={(event) => change({ description: event.target.value })} />
        </FormRow>
        <Switch id="p_archive" label={t('archiver')} className="custom-switch-on-danger" {...bind('isArchived')} />
      </div>
      <div className="card-footer">
        <Link to={adminUrl('admin_groupe')} className="btn btn-default btn-md">
          <i className="fas fa-circle-left" /> {t('back')}
        </Link>
        <button type="submit" className="btn btn-success btn-md float-right" disabled={save.isPending}>
          <i className="fas fa-save" /> {t('save')}
        </button>
      </div>
    </form>
  );
}

function MembersCard({ id, members, people, canChangeMembers }: { id: number } & Omit<GroupForm, keyof GroupDetails>) {
  const { t } = useI18n();
  const { values, bind } = useForm({ members });
  const save = useSave(() => api.put(`/admin/groups/${id}/members`, values));

  function submit(event: FormEvent) {
    event.preventDefault();
    save.mutate();
  }

  return (
    <form className="card" onSubmit={submit}>
      <div className="card-header">
        <h3 className="card-title">
          <i className="fas fa-users" /> {t('groupe_membres')} ({members.length})
        </h3>
      </div>
      <div className="card-body">
        <p>{t('groupe_membres_explain')}</p>
        <DualList
          items={people.map(({ login, name, isActive }) => ({ id: login, name: `${name} (${login})${isActive ? '' : ` - ${t('groupe_membre_inactif')}`}` }))}
          availableLabel={t('groupe_utilisateurs_disponibles')}
          selectedLabel={t('groupe_membres')}
          height={400}
          isDisabled={!canChangeMembers}
          {...bind('members')}
        />
      </div>
      <div className="card-footer">
        <button type="submit" className="btn btn-success btn-md float-right" disabled={save.isPending || !canChangeMembers}>
          <i className="fas fa-save" /> {t('save')}
        </button>
      </div>
    </form>
  );
}
