import { useState } from 'react';
import { Link } from 'react-router';

import { api } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import { DeletionDialog } from '../form/DeletionDialog';
import { useSave } from '../form/useSave';
import { adminUrl } from '../menu';
import { usePageParams } from '../usePageParams';
import { useSites, type Named } from './api';
import { NewSitePage, SitePage } from './SiteFormPage';

/** « p_action » : 1 pour créer un site, 3 pour le modifier. */
export function SitesPage() {
  const { p_action: action, p_idsite: id } = usePageParams('p_action', 'p_idsite');
  if (action === 1) {
    return <NewSitePage />;
  }
  return action === 3 && id ? <SitePage id={id} /> : <SiteList />;
}

function SiteList() {
  const { t } = useI18n();
  const sites = useSites();
  const [toDelete, setToDelete] = useState<Named | null>(null);
  const remove = useSave((id: number) => api.delete(`/admin/sites/${id}`));

  return (
    <div className="card">
      <div className="card-header">
        <p>{t('admin_site_explications')}</p>
        <Link className="btn btn-md bg-success" to={`${adminUrl('admin_site')}&p_action=1`}>
          <i className="fa fa-add" /> {t('display_add_site')}
        </Link>
      </div>
      <div className="card-body table-responsive p-0">
        <table className="table table-striped">
          <thead>
            <tr>
              <th style={{ width: 10 }} />
              <th>{t('site_code')}</th>
              <th>{t('site_name')}</th>
              <th>{t('site_cp')}</th>
              <th>{t('site_ville')}</th>
              <th>{t('action')}</th>
            </tr>
          </thead>
          <tbody>
            {sites.map((site) => (
              <tr key={site.id}>
                <td>
                  {site.isRestricted && (
                    <Link className="btn btn-primary btn-sm" to={`${adminUrl('admin_access_site')}&p_id_site=${site.id}`} title={t('admin_access_site')}>
                      <span className="fa fa-lock" />
                    </Link>
                  )}
                </td>
                <td>{site.code}</td>
                <td>{site.name}</td>
                <td>{site.postalCode}</td>
                <td>{site.city}</td>
                <td>
                  <div className="btn-group btn-group-sm" role="group">
                    <Link to={`${adminUrl('admin_site')}&p_action=3&p_idsite=${site.id}`} className="btn btn-primary" title={t('edit')}>
                      <i className="icon fa fa-edit" />
                    </Link>
                    <button type="button" className="btn btn-danger" title={t('delete')} onClick={() => setToDelete(site)}>
                      <i className="icon fa fa-trash" />
                    </button>
                  </div>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
      {toDelete && <DeletionDialog name={toDelete.name} onConfirm={() => remove.mutate(toDelete.id)} onClose={() => setToDelete(null)} />}
    </div>
  );
}
