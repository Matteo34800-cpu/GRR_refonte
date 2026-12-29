import { useConfig } from '../../shared/api/config';
import { useI18n } from '../../shared/i18n/i18n';
import type { Account, Preferences } from './api';
import { Field } from './Field';

const LIST_TYPES = { list: 'liste_area_list_format', select: 'select_area_list_format', item: 'item_area_list_format' };
/** Vues de tout le domaine, enregistrées comme des nombres négatifs. */
const AREA_VIEWS = { [-1]: 'default_room_all', [-2]: 'default_room_week_all', [-3]: 'default_room_month_all', [-4]: 'default_room_month_all_bis' };
const NONE = -1;

interface Props {
  account: Account;
  value: Preferences;
  onChange: (value: Preferences) => void;
}

/** Affichage du menu, planning ouvert en premier, thème et langue. */
export function PreferenceFields({ account, value, onChange }: Props) {
  const { t } = useI18n();
  const { locales } = useConfig();
  const change = (changes: Partial<Preferences>) => onChange({ ...value, ...changes });
  return (
    <>
      <div className="mb-3">
        <div className="mb-1">{t('explain_area_list_format')}</div>
        {Object.entries(LIST_TYPES).map(([type, label]) => (
          <div key={type} className="form-check">
            <input
              className="form-check-input"
              type="radio"
              id={`format_${type}`}
              checked={value.listType === type}
              disabled={!account.can.listType}
              onChange={() => change({ listType: type })}
            />
            <label className="form-check-label" htmlFor={`format_${type}`}>
              {t(label)}
            </label>
          </div>
        ))}
      </div>
      {account.can.places && <PlaceFields account={account} value={value} onChange={change} />}
      <div className="mt-3">
        <Field id="default_css" label={t('compte_theme')} isWide>
          <select className="form-select" id="default_css" value={value.theme} disabled={!account.can.theme} onChange={(event) => change({ theme: event.target.value })}>
            <option value="">{t('compte_choix_admin')}</option>
            {account.themes.map(({ id, name }) => (
              <option key={id} value={id}>
                {name}
              </option>
            ))}
          </select>
        </Field>
      </div>
      <Field id="default_language" label={t('compte_langue')} isWide>
        <select className="form-select" id="default_language" value={value.locale} disabled={!account.can.locale} onChange={(event) => change({ locale: event.target.value })}>
          <option value="">{t('compte_choix_admin')}</option>
          {locales.map(({ code, name }) => (
            <option key={code} value={code}>
              {name}
            </option>
          ))}
        </select>
      </Field>
    </>
  );
}

/** Choisir un site ou un domaine remet à zéro ce qui en dépend. */
function PlaceFields({ account: { sites, areas }, value: { site, area, room }, onChange }: { account: Account; value: Preferences; onChange: (changes: Partial<Preferences>) => void }) {
  const { t } = useI18n();
  const offered = sites ? areas.filter((candidate) => candidate.site === site) : areas;
  const rooms = offered.find(({ id }) => id === area)?.rooms ?? [];
  return (
    <>
      <div className="mb-1">{t(sites ? 'explain_default_area_and_room_and_site' : 'explain_default_area_and_room')}</div>
      {sites && (
        <Field id="p_id_site" label={t('default_site')} isWide>
          <select className="form-select" id="p_id_site" value={site} onChange={(event) => onChange({ site: Number(event.target.value), area: NONE, room: NONE })}>
            <option value={NONE}>{t('choose_a_site')}</option>
            {sites.map(({ id, name }) => (
              <option key={id} value={id}>
                {name}
              </option>
            ))}
          </select>
        </Field>
      )}
      <Field id="p_id_area" label={t('default_area')} isWide>
        <select className="form-select" id="p_id_area" value={area} onChange={(event) => onChange({ area: Number(event.target.value), room: Math.min(room, NONE) })}>
          <option value={NONE}>{t('choose_an_area')}</option>
          {offered.map(({ id, name, isRestricted }) => (
            <option key={id} value={id}>
              {name}
              {isRestricted && ` (${t('restricted')})`}
            </option>
          ))}
        </select>
      </Field>
      <Field id="p_id_room" label={t('default_room')} isWide>
        <select className="form-select" id="p_id_room" value={room} onChange={(event) => onChange({ room: Number(event.target.value) })}>
          {Object.entries(AREA_VIEWS).map(([view, label]) => (
            <option key={view} value={view}>
              {t(label)}
            </option>
          ))}
          {rooms.map(({ id, name }) => (
            <option key={id} value={id}>
              {name} {t('display_week')}
            </option>
          ))}
        </select>
      </Field>
    </>
  );
}
