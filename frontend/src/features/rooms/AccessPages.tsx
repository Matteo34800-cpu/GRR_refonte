import type { ReactNode } from 'react';
import { useSearchParams } from 'react-router';

import { useI18n } from '../../shared/i18n/i18n';
import { ErrorMessage } from '../../shared/ui/ErrorMessage';
import { useAreaAccess, useRoomAccess, type Person } from './api';

const centered = { textAlign: 'center' } as const;

/** Qui a des droits particuliers sur une ressource. */
export function RoomAccessPage() {
  const { t } = useI18n();
  const [query] = useSearchParams();
  const { data, error } = useRoomAccess(Number(query.get('id_room')));
  if (!data) {
    return error && <ErrorMessage error={error} />;
  }
  const { name, area, areaAdministrators, managers, followers, areaMembers, bookers } = data;
  return (
    <div id="container">
      <h3 style={centered}>
        {t('room')}
        {t('deux_points')} {name}
      </h3>
      <h3 style={centered}>
        ({area.name}
        {area.isRestricted && (
          <>
            {' '}
            - <Restricted />
          </>
        )}
        )
      </h3>
      <h2>{t('utilisateurs_ayant_privileges')}</h2>
      <PeopleLists
        lists={[
          ['utilisateurs_administrateurs_domaine', areaAdministrators],
          ['utilisateurs_gestionnaires_ressource', managers],
          ['utilisateurs_mail_automatique', followers],
          ['utilisateurs_acces_restreint', areaMembers],
        ]}
        whenEmpty="aucun_utilisateur"
      />
      {bookers && <PeopleLists lists={[['utilisateurs_reservant', bookers]]} whenEmpty="aucun_utilisateur_reservant" />}
    </div>
  );
}

/** Qui a des droits particuliers sur un domaine. */
export function AreaAccessPage() {
  const { t } = useI18n();
  const [query] = useSearchParams();
  const { data, error } = useAreaAccess(Number(query.get('area_id')));
  if (!data) {
    return error && <ErrorMessage error={error} />;
  }
  return (
    <div id="container">
      <h3 style={centered}>
        {t('match_area')}
        {t('deux_points')} {data.name}{' '}
        {data.isRestricted && (
          <>
            (<Restricted />)
          </>
        )}
      </h3>
      <h2>{t('utilisateurs_ayant_privileges_sur_domaine')}</h2>
      <PeopleLists
        lists={[
          ['utilisateurs_administrateurs_domaine', data.administrators],
          ['utilisateurs_acces_restreint_domaine', data.members],
        ]}
        whenEmpty="aucun_utilisateur"
      />
    </div>
  );
}

function Restricted(): ReactNode {
  const { t } = useI18n();
  return <span className="avertissement">{t('access')}</span>;
}

/** Une liste par sorte de droits, avec la clé de son titre. */
function PeopleLists({ lists, whenEmpty }: { lists: [string, Person[]][]; whenEmpty: string }) {
  const { t } = useI18n();
  const filled = lists.filter(([, people]) => people.length > 0);
  if (filled.length === 0) {
    return <p>{t(whenEmpty)}</p>;
  }
  return filled.map(([title, people]) => (
    <section key={title}>
      <h3>{t(title)}</h3>
      <ul>
        {people.map(({ login, name, isActive }) => (
          <li key={login}>
            {name} ({login}){' '}
            {!isActive && (
              <>
                - <i>{t('no_activ_user')}</i>
              </>
            )}
          </li>
        ))}
      </ul>
    </section>
  ));
}
