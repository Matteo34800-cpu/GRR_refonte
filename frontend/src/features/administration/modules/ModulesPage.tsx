import { Link } from 'react-router';

import { api } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import { Switch } from '../form/fields';
import { useSave } from '../form/useSave';
import { adminUrl } from '../menu';
import { moduleUrl, useModules, type ModuleRow } from './api';

export function ModulesPage() {
  const { t } = useI18n();
  const modules = useModules();
  const save = useSave(({ id, isActive }: Pick<ModuleRow, 'id' | 'isActive'>) => api.put(moduleUrl(id), { isActive }));
  return (
    <div className="card-body">
      <div className="card card-success">
        <div className="card-header">
          <h3 className="card-title">{t('Module_Ext_Gestion')}</h3>
        </div>
        <div className="card-body no-padding">
          <table className="table table-striped">
            <thead>
              <tr>
                {['name', 'sum_by_descrip', 'version', 'auteur', 'licence', 'action'].map((column) => (
                  <th key={column}>{t(column)}</th>
                ))}
              </tr>
            </thead>
            <tbody>
              {modules.map(({ id, isInstalled, isActive, ...module }) => (
                <tr key={id}>
                  <td>
                    {module.name} ({id})
                  </td>
                  <td>{module.summary}</td>
                  <td>{module.version}</td>
                  <td>{module.author}</td>
                  <td>{module.licence}</td>
                  <td>
                    {isInstalled ? (
                      <Switch id={id} label="" ariaLabel={module.name} isDisabled={save.isPending} value={isActive} onChange={(checked) => save.mutate({ id, isActive: checked })} />
                    ) : (
                      <button type="button" className="btn btn-link p-0" disabled={save.isPending} onClick={() => save.mutate({ id, isActive: false })}>
                        {t('Installer')}
                      </button>
                    )}
                    {isActive && module.hasSettings && <Link to={`${adminUrl('admin_module_config')}&m=${encodeURIComponent(id)}`}>{t('admin_configurer')}</Link>}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}
