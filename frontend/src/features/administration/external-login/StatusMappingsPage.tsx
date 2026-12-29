import { useSuspenseQuery } from '@tanstack/react-query';
import { useState } from 'react';

import { api } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import { Card } from '../form/Card';
import { DeletionDialog } from '../form/DeletionDialog';
import { Select, type Choices } from '../form/fields';
import { useForm } from '../form/useForm';
import { useSave } from '../form/useSave';
import { useStatusChoices } from './statuses';

interface Mapping {
  id: number;
  code: string;
  label: string;
  status: string;
}

const URL = '/admin/status-mappings';

/** Statut donné à la première connexion, selon la fonction que transmet le serveur CAS. */
export function StatusMappingsPage() {
  const { t } = useI18n();
  const { data } = useSuspenseQuery({ queryKey: ['admin', 'status-mappings'], queryFn: () => api.get<{ mappings: Mapping[]; statuses: string[] }>(URL) });
  const choices = useStatusChoices(data.statuses);
  const [deleted, setDeleted] = useState<Mapping | null>(null);
  const remove = useSave((id: number) => api.delete(`${URL}/${id}`));
  return (
    <>
      <div className="callout callout-info">
        <p>{t('admin_corresp_statut_desc')}</p>
      </div>
      <AddForm choices={choices} />
      <Card icon="exchange-alt" title={t('admin_corresp_statut')} tools={<span className="badge badge-secondary">{data.mappings.length}</span>}>
        {data.mappings.length === 0 ? (
          <p className="text-muted mb-0">{t('aucune_correspondance')}</p>
        ) : (
          <table className="table table-striped table-sm mb-0">
            <thead>
              <tr>
                <th>{t('code_fonction')}</th>
                <th>{t('libelle_fonction')}</th>
                <th style={{ width: '35%' }}>{t('statut_grr')}</th>
                <th style={{ width: '1%' }} />
              </tr>
            </thead>
            <tbody>
              {data.mappings.map((mapping) => (
                <MappingRow key={`${mapping.id} ${mapping.status}`} mapping={mapping} choices={choices} onDelete={() => setDeleted(mapping)} />
              ))}
            </tbody>
          </table>
        )}
      </Card>
      {deleted && (
        <DeletionDialog name={deleted.code} onConfirm={() => remove.mutate(deleted.id)} onClose={() => setDeleted(null)} />
      )}
    </>
  );
}

function AddForm({ choices }: { choices: Choices<string> }) {
  const { t } = useI18n();
  const empty = { code: '', label: '', status: choices[0]?.[0] ?? '' };
  const { values, bind, change } = useForm(empty);
  const add = useSave(
    () => api.post(URL, values),
    () => change(empty),
  );
  const text = (name: 'code' | 'label', id: string, title: string, width: number, maxLength: number) => (
    <div className={`form-group col-md-${width}`}>
      <label htmlFor={id}>{t(title)}</label>
      <input type="text" className="form-control" id={id} maxLength={maxLength} required value={values[name]} onChange={(event) => bind(name).onChange(event.target.value)} />
    </div>
  );
  return (
    <form
      onSubmit={(event) => {
        event.preventDefault();
        add.mutate();
      }}
    >
      <Card
        className="card-success card-outline"
        icon="plus"
        title={t('ajout_correspondance_profil_statut')}
        footer={
          <button type="submit" className="btn btn-success" disabled={add.isPending}>
            <i className="fas fa-plus" /> {t('OK')}
          </button>
        }
      >
        <div className="form-row">
          {text('code', 'p_code_fonction', 'code_fonction', 4, 30)}
          {text('label', 'p_libelle_fonction', 'libelle_fonction', 5, 200)}
          <div className="form-group col-md-3">
            <label htmlFor="p_statut_grr">{t('statut_grr')}</label>
            <Select id="p_statut_grr" choices={choices} {...bind('status')} />
          </div>
        </div>
      </Card>
    </form>
  );
}

/** Un statut que cette personne ne peut pas donner se lit seulement. */
function MappingRow({ mapping: { id, code, label, status }, choices, onDelete }: { mapping: Mapping; choices: Choices<string>; onDelete: () => void }) {
  const { t } = useI18n();
  const [chosen, setChosen] = useState(status);
  const change = useSave(() => api.put(`${URL}/${id}`, { status: chosen }));
  const isEditable = choices.some(([choice]) => choice === status);
  const [readOnlyChoice] = useStatusChoices([status]);
  return (
    <tr>
      <td className="align-middle">
        <code>{code}</code>
      </td>
      <td className="align-middle">{label}</td>
      <td>
        {isEditable ? (
          <div className="input-group input-group-sm">
            <Select aria-label={`${t('statut_grr_modif')} ${code}`} choices={choices} value={chosen} onChange={setChosen} />
            <div className="input-group-append">
              <button type="button" className="btn btn-primary" title={t('statut_grr_modif')} disabled={change.isPending} onClick={() => change.mutate()}>
                <i className="fas fa-save" />
              </button>
            </div>
          </div>
        ) : (
          readOnlyChoice?.[1]
        )}
      </td>
      <td className="text-nowrap">
        {isEditable && (
          <button type="button" className="btn btn-danger btn-sm" title={t('delete')} onClick={onDelete}>
            <i className="fas fa-trash-alt" />
          </button>
        )}
      </td>
    </tr>
  );
}
