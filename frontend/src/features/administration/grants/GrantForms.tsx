import type { FormEvent, ReactNode } from 'react';

import { api } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import { DualList } from '../form/DualList';
import { useForm } from '../form/useForm';
import { useSave } from '../form/useSave';
import { useGrantHolders, type Grant, type GrantHolders } from './api';

interface Props {
  grant: Grant;
  places: number[];
}

const LIST_HEIGHT = 500;

/** Personnes et groupes qui ont ce droit sur ces lieux. Chaque carte s'enregistre à part. */
export function GrantForms({ grant, places }: Props) {
  const holders = useGrantHolders(grant, places);
  return (
    <div className="row">
      {/* Les droits des groupes changent la liste des personnes : la recommencer quand elle change */}
      <PeopleCard key={JSON.stringify(holders.people)} {...{ grant, places, holders }} />
      <GroupsCard {...{ grant, places, holders }} />
    </div>
  );
}

function PeopleCard({ grant, places, holders }: Props & { holders: GrantHolders }) {
  const { t } = useI18n();
  const individuals = holders.people.filter(({ group }) => group === null);
  const { values, bind } = useForm({ logins: individuals.map(({ login }) => login) });
  const save = useSave(() => api.put(`/admin/grants/${grant}/people`, { places, ...values }));
  return (
    <GrantCard title={t('admin_user')} icon="user" isSaving={save.isPending} onSubmit={() => save.mutate()}>
      <DualList
        items={[...holders.availablePeople, ...individuals].map(({ login, name }) => ({ id: login, name }))}
        fixed={holders.people.filter(({ group }) => group !== null).map(({ login, name, group }) => ({ id: `${login}-${group}`, name: `${name} (${group})` }))}
        availableLabel={t('admin_dual_utilisateurs_dispo')}
        selectedLabel={t('admin_dual_utilisateurs_select')}
        height={LIST_HEIGHT}
        {...bind('logins')}
      />
    </GrantCard>
  );
}

function GroupsCard({ grant, places, holders }: Props & { holders: GrantHolders }) {
  const { t } = useI18n();
  const { values, bind } = useForm({ groups: holders.groups });
  const save = useSave(() => api.put(`/admin/grants/${grant}/groups`, { places, ...values }));
  return (
    <GrantCard title={t('groupes')} icon="user-group" isSaving={save.isPending} onSubmit={() => save.mutate()}>
      <DualList items={holders.availableGroups} availableLabel={t('admin_dual_groupes_dispo')} selectedLabel={t('admin_dual_groupes_select')} height={LIST_HEIGHT} {...bind('groups')} />
    </GrantCard>
  );
}

function GrantCard({ title, icon, isSaving, onSubmit, children }: { title: string; icon: string; isSaving: boolean; onSubmit: () => void; children: ReactNode }) {
  const { t } = useI18n();

  function submit(event: FormEvent) {
    event.preventDefault();
    onSubmit();
  }

  return (
    <div className="col col-sm-12 col-lg-6">
      <form className="card" aria-label={title} onSubmit={submit}>
        <div className="card-header">
          <h3 className="card-title">
            <i className={`fas fa-${icon}`} /> {title}
          </h3>
        </div>
        <div className="card-body">{children}</div>
        <div className="card-footer text-center">
          <button type="submit" className="btn btn-primary btn-md" disabled={isSaving}>
            <i className="fas fa-save" /> {t('save')}
          </button>
        </div>
      </form>
    </div>
  );
}
