import { useState } from 'react';
import { Link, useNavigate } from 'react-router';

import { api } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import { Select, Switch } from '../form/fields';
import { useSave } from '../form/useSave';
import { adminUrl } from '../menu';
import { usePageParams } from '../usePageParams';
import { useResourceTree, type AreaRow } from './api';

/** Domaines et ressources, repliables. */
export function ResourcesPage() {
  const { t } = useI18n();
  const navigate = useNavigate();
  const { p_id_site: siteId, p_id_area: areaId } = usePageParams('p_id_site', 'p_id_area');
  const tree = useResourceTree(areaId ? `?area=${areaId}` : siteId ? `?site=${siteId}` : '');
  const [closed, setClosed] = useState<number[]>([]);
  const toggle = (id: number) => setClosed(closed.includes(id) ? closed.filter((other) => other !== id) : [...closed, id]);

  return (
    <>
      {tree.sites.length > 1 && (
        <div className="form-group row">
          <label className="col col-md-2" htmlFor="site">
            {t('sites')}
          </label>
          <div className="col col-md-10">
            <Select
              id="site"
              value={tree.siteId}
              onChange={(id) => void navigate(`${adminUrl('admin_room')}${id === null ? '' : `&p_id_site=${id}`}`)}
              choices={[[null, t('choose_a_site')], ...tree.sites.map(({ id, name }) => [id, name] as const)]}
            />
          </div>
        </div>
      )}
      {(!tree.isMultisite || tree.siteId !== null) && (
        <>
          <div className="mb-2 text-right">
            <div className="btn-group btn-group-sm" role="group">
              <button type="button" className="btn btn-default" onClick={() => setClosed([])}>
                <i className="fa fa-angles-down" /> {t('admin_room_deplier_tout')}
              </button>
              <button type="button" className="btn btn-default" onClick={() => setClosed(tree.areas.map(({ id }) => id))}>
                <i className="fa fa-angles-up" /> {t('admin_room_replier_tout')}
              </button>
              {tree.canAddArea ? (
                <Link className="btn btn-success" to={`${adminUrl('admin_edit_domaine')}&p_action=1${tree.siteId === null ? '' : `&p_id_site=${tree.siteId}`}`}>
                  <i className="fa fa-add" /> {t('addarea')}
                </Link>
              ) : (
                <button type="button" className="btn btn-secondary" disabled>
                  <i className="fa fa-add" /> {t('addarea')}
                </button>
              )}
            </div>
          </div>
          <div className="accordion">
            {tree.areas.map((area) => (
              <AreaCard key={area.id} area={area} isOpen={!closed.includes(area.id)} onToggle={() => toggle(area.id)} />
            ))}
          </div>
        </>
      )}
      {tree.canToggleMultisite && <MultisiteCard isEnabled={tree.isMultisite} />}
    </>
  );
}

function AreaCard({ area, isOpen, onToggle }: { area: AreaRow; isOpen: boolean; onToggle: () => void }) {
  const { t } = useI18n();
  return (
    <section className="card mb-2" aria-label={area.name}>
      <div className="card-header bg-gray p-2">
        <div className="d-flex justify-content-between align-items-center">
          {area.isRestricted ? (
            <Link className="btn btn-primary btn-sm" to={`${adminUrl('admin_access_area')}&p_id_area=${area.id}`} title={t('admin_access_area')}>
              <span className="fa fa-lock" />
            </Link>
          ) : (
            <span />
          )}
          <button type="button" className="btn btn-link text-left p-0 text-dark text-decoration-none" aria-expanded={isOpen} onClick={onToggle}>
            <h5 className="text-white">
              {area.name} <i className={`fa fa-angles-${isOpen ? 'up' : 'down'}`} />
            </h5>
          </button>
          <div className="btn-group btn-group-sm" role="group">
            <Link className="btn btn-primary" to={`${adminUrl('admin_edit_domaine')}&p_action=3&p_id_area=${area.id}`} title={t('edit')}>
              <span className="fa fa-edit" />
            </Link>
            <ActionLink isAllowed={area.canDelete} look="btn-success" icon="copy" url={`${adminUrl('admin_edit_domaine')}&p_action=2&p_id_area=${area.id}`} title={t('duplique_domaine')} />
            <ActionLink isAllowed={area.canDelete} look="btn-danger" icon="trash" url={`${adminUrl('admin_room_del')}&p_type=area&p_id_area=${area.id}`} title={t('delete')} />
            <Link className="btn btn-primary" to={`${adminUrl('admin_type_area')}&p_id_area=${area.id}`} title={t('admin_type_area')}>
              <span className="fa fa-tags" />
            </Link>
            <PopupButton url={`/vuedroitsdomaine?area_id=${area.id}`} icon="fas fa-user-shield" title={t('privileges')} />
          </div>
        </div>
      </div>
      {isOpen && (
        <div className="card-body p-2">
          {area.rooms.length === 0 ? (
            <div className="mt-2 text-muted">{t('no_rooms_for_area')}</div>
          ) : (
            <table className="table table-sm mb-0">
              <tbody>
                {area.rooms.map((room) => (
                  <tr key={room.id}>
                    <td width="80">
                      {room.hasBookingList && (
                        <Link className="btn btn-primary btn-sm" to={`${adminUrl('admin_book_room')}&p_id_room=${room.id}`} title={t('admin_access_area')}>
                          <span className="fa fa-lock" />
                        </Link>
                      )}
                      {!room.isAvailable && <span className="fa fa-ban" style={{ color: 'red' }} />}
                      {room.isConfidential && <span className="fa fa-user-secret" style={{ color: 'green' }} />}
                    </td>
                    <td>
                      {room.name}{' '}
                      <i>
                        {room.description} {room.capacity > 0 && `(${room.capacity} ${t('admin_room_capacite_max')})`}
                      </i>
                    </td>
                    <td className="text-right">
                      <div className="btn-group btn-group-sm" role="group">
                        <Link className="btn btn-primary btn-sm" to={`${adminUrl('admin_edit_ressource')}&p_action=3&p_room=${room.id}`} title={t('edit')}>
                          <span className="fa fa-edit" />
                        </Link>
                        <Link className="btn btn-success btn-sm" to={`${adminUrl('admin_edit_ressource')}&p_action=2&p_room=${room.id}`} title={t('duplique_ressource')}>
                          <span className="fa fa-copy" />
                        </Link>
                        <Link className="btn btn-danger btn-sm" to={`${adminUrl('admin_room_del')}&p_type=room&p_room=${room.id}&p_id_area=${area.id}`} title={t('delete')}>
                          <span className="fa fa-trash" />
                        </Link>
                        <PopupButton url={`/vuedroitsressource?id_room=${room.id}`} icon="fas fa-user-shield" title={t('privileges')} />
                        <PopupButton url={`/ressourcefiche?id_room=${room.id}`} icon="fa fa-newspaper" title={t('fiche_ressource')} />
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          )}
          <div className="mt-2">
            <Link to={`${adminUrl('admin_edit_ressource')}&p_action=1&p_id_area=${area.id}`} className="btn btn-sm btn-success">
              <i className="fa fa-plus" /> {t('addroom')}
            </Link>
          </div>
        </div>
      )}
    </section>
  );
}

function ActionLink({ isAllowed, look, icon, url, title }: { isAllowed: boolean; look: string; icon: string; url: string; title: string }) {
  return isAllowed ? (
    <Link className={`btn ${look}`} to={url} title={title}>
      <span className={`fa fa-${icon}`} />
    </Link>
  ) : (
    <button type="button" className="btn btn-secondary" title={title} disabled>
      <span className={`fa fa-${icon}`} />
    </button>
  );
}

/** Ouvre une page hors de l'administration dans une petite fenêtre. */
export function PopupButton({ url, icon, title, className = 'btn btn-info' }: { url: string; icon: string; title: string; className?: string }) {
  return (
    <button type="button" className={className} title={title} onClick={() => window.open(url, '', 'width=600,height=480,scrollbars=yes,resizable=yes')}>
      <span className={icon} />
    </button>
  );
}

function MultisiteCard({ isEnabled }: { isEnabled: boolean }) {
  const { t } = useI18n();
  const toggle = useSave((isOn: boolean) => api.put('/admin/sites/module', { isEnabled: isOn }));
  return (
    <div className="card card-warning card-outline card-tabs">
      <table className="table table-striped">
        <thead>
          <tr>
            <th>{t('name')}</th>
            <th>{t('sum_by_descrip')}</th>
            <th>{t('action')}</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td>{t('Activer_module_multisite')}</td>
            <td>{t('explain_multisite')}</td>
            <td>
              <Switch id="p_module_multisite" label={<span className="sr-only">{t('Activer_module_multisite')}</span>} value={isEnabled} isDisabled={toggle.isPending} onChange={(isOn) => toggle.mutate(isOn)} />
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  );
}
