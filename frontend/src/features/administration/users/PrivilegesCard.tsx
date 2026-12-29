import { useI18n } from '../../../shared/i18n/i18n';
import { Card } from '../form/Card';
import type { PlacePrivileges, Privileges } from './api';

/** Ce que peut faire la personne, en plus de ce que permet son statut. */
export function PrivilegesCard({ privileges: { sites, areas, bookableRooms }, isAdministrator }: { privileges: Privileges; isAdministrator: boolean }) {
  const { t } = useI18n();
  const hasNone = sites.length + areas.length + bookableRooms.length === 0;
  return (
    <div className="col-lg-6">
      <Card title={t('liste_privileges')} icon="id-card" className="col-12">
        <ul>
          {sites.map((site, index) => (
            <Place key={index} kind={t('match_site')} place={site} administration="administrateur_du_site" access="a_acces_au_site" />
          ))}
          {areas.map((area, index) => (
            <Place key={index} kind={t('match_area')} place={area} administration="administrateur_du_domaine" access="a_acces_au_domaine" />
          ))}
          {bookableRooms.length > 0 && (
            <li>
              {t('user_can_book')}
              <ul>
                {bookableRooms.map(({ id, name }) => (
                  <li key={id}>
                    {name} ({id})
                  </li>
                ))}
              </ul>
            </li>
          )}
          {isAdministrator && <li>{t('administrateur_general')}</li>}
          {!isAdministrator && hasNone && <li>{t('pas_de_privileges')}</li>}
        </ul>
      </Card>
    </div>
  );
}

function Place({ kind, place, administration, access }: { kind: string; place: PlacePrivileges; administration: string; access: string }) {
  const { t } = useI18n();
  return (
    <li>
      {kind} {place.name}
      {place.isRestricted && ` (${t('restricted')})`}
      <ul>
        {place.administers && <li>{t(administration)}</li>}
        {place.hasAccess && <li>{t(access)}</li>}
        {place.managedRooms.length > 0 && (
          <li>
            {t('gestionnaire_des_ressources_suivantes')}
            <br />
            {place.managesAllRooms ? t('all_rooms') : <Rooms names={place.managedRooms} />}
          </li>
        )}
        {place.notifiedRooms.length > 0 && (
          <li>
            {t('est_prevenu_par_mail')}
            <br />
            <Rooms names={place.notifiedRooms} />
          </li>
        )}
      </ul>
    </li>
  );
}

function Rooms({ names }: { names: string[] }) {
  return names.map((name, index) => <div key={index}>- {name}</div>);
}
