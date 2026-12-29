import type { FormEvent } from 'react';
import { Link } from 'react-router';

import { api } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import { useForm } from '../form/useForm';
import { useSave } from '../form/useSave';
import { adminUrl, useAdminMenu } from '../menu';
import { Subtitle } from '../Subtitle';
import { usePageParams } from '../usePageParams';
import { useAreaBookingTypes } from './api';

/** Types proposés dans le domaine « p_id_area ». */
export function AreaTypesPage() {
  const { p_id_area: areaId } = usePageParams('p_id_area');
  return areaId && <AreaTypes key={areaId} areaId={areaId} />;
}

function AreaTypes({ areaId }: { areaId: number }) {
  const { t } = useI18n();
  const { areaName, types, ...saved } = useAreaBookingTypes(areaId);
  const { values, change } = useForm({ used: saved.used, default: saved.default });
  const canAddType = useAdminMenu().pages.includes('admin_type');
  const save = useSave(() => api.put(`/admin/areas/${areaId}/booking-types`, values));

  function submit(event: FormEvent) {
    event.preventDefault();
    save.mutate();
  }

  return (
    <>
      <Subtitle>{areaName}</Subtitle>
      <div className="callout callout-info">{t('explications_active_type')}</div>
      <form className="card" onSubmit={submit}>
        <div className="card-header">
          {canAddType && (
            <Link className="btn bg-green" to={adminUrl('admin_type_modify')}>
              <i className="icon fa fa-plus" /> {t('display_add_type')}
            </Link>
          )}
        </div>
        <div className="card-body">
          <table className="table table-striped">
            <thead>
              <tr>
                <th style={{ width: 10 }}>{t('type_num')}</th>
                <th>{t('type_name')}</th>
                <th style={{ width: 20 }}>{t('type_color')}</th>
                <th>{t('type_order')}</th>
                <th>{t('type_valide_domaine')}</th>
                <th>{t('type_par_defaut')}</th>
              </tr>
            </thead>
            <tbody>
              {types.map((type) => (
                <tr key={type.id}>
                  <td>{type.letter}</td>
                  <td>{type.name}</td>
                  <td style={{ backgroundColor: type.backgroundColor, color: type.textColor }}>Texte</td>
                  <td>{type.position}</td>
                  <td>
                    <input
                      type="checkbox"
                      aria-label={`${t('type_valide_domaine')} : ${type.name}`}
                      checked={values.used.includes(type.id)}
                      onChange={(event) => change({ used: event.target.checked ? [...values.used, type.id] : values.used.filter((id) => id !== type.id) })}
                    />
                  </td>
                  <td>
                    <input type="radio" name="default" aria-label={`${t('type_par_defaut')} : ${type.name}`} checked={values.default === type.id} onChange={() => change({ default: type.id })} />
                  </td>
                </tr>
              ))}
              <tr>
                <td colSpan={5} />
                <td>
                  <label className="font-weight-normal mb-0">
                    <input type="radio" name="default" checked={values.default === null} onChange={() => change({ default: null })} /> {t('nobody')}
                  </label>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div className="card-footer">
          <Link to={adminUrl('admin_room')} className="btn btn-default btn-md">
            <i className="fas fa-circle-left" /> {t('back')}
          </Link>
          <button type="submit" disabled={save.isPending} className="btn btn-primary btn-md float-right">
            <i className="fas fa-save" /> {t('save')}
          </button>
        </div>
      </form>
    </>
  );
}
