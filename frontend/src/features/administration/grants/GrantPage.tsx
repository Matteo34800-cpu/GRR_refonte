import { useNavigate } from 'react-router';

import { useI18n } from '../../../shared/i18n/i18n';
import { Select } from '../form/fields';
import { adminUrl } from '../menu';
import { usePageParams } from '../usePageParams';
import { useGrantPlaces, type Grant, type GrantPlace } from './api';
import { GrantForms } from './GrantForms';

interface Props {
  grant: Grant;
  /** Nom de la page, et du paramètre de l'adresse qui désigne le lieu. */
  page: string;
  param: string;
  /** Clés de traduction de l'intitulé et de l'explication. */
  label: string;
  explanation?: string;
}

/** Choix d'un site, d'un domaine ou d'une ressource, puis de ceux qui y ont un droit. */
export function GrantPage({ grant, page, param, label, explanation }: Props) {
  const { t } = useI18n();
  const navigate = useNavigate();
  const { [param]: asked } = usePageParams(param);
  const places = useGrantPlaces(grant);
  const place = places.find(({ id }) => id === asked);

  return (
    <>
      {explanation && (
        <>
          <p>{t(explanation)}</p>
          <hr />
        </>
      )}
      <div className="form-group">
        <label className="col col-sm-3" htmlFor={param}>
          {t(label)}
        </label>
        <div className="col col-lg-6">
          <Select
            id={param}
            value={place?.id ?? null}
            onChange={(id) => void navigate(`${adminUrl(page)}${id === null ? '' : `&${param}=${id}`}`)}
            choices={[[null, t('select')], ...places.map((choice) => [choice.id, fullName(choice)] as const)]}
          />
        </div>
      </div>
      {places.length === 0 && grant === 'room-booking' && <p>{t('no_restricted_room')}</p>}
      <hr />
      {place && <GrantForms key={place.id} grant={grant} places={[place.id]} />}
    </>
  );
}

const fullName = ({ name, area }: GrantPlace) => [area?.site, area?.name, name].filter(Boolean).join(' > ');
