import { useConfig } from '../../../shared/api/config';
import { useI18n } from '../../../shared/i18n/i18n';
import type { Preferences } from '../../account/api';
import { AREA_VIEWS, LIST_TYPES, NO_PLACE } from '../../account/preferences';
import { Card } from '../form/Card';
import { SelectField, type Choices } from '../form/fields';
import type { Binding } from '../form/useForm';
import type { FormChoices } from './api';

const COLUMNS: [number, number] = [6, 6];

/** Choisir un site ou un domaine remet à zéro ce qui en dépend. */
export function PreferencesCard({ choices: { sites, areas, themes }, value, onChange }: { choices: FormChoices } & Binding<Preferences>) {
  const { t } = useI18n();
  const { locales } = useConfig();
  const change = (changes: Partial<Preferences>) => onChange({ ...value, ...changes });
  const offered = sites ? areas.filter(({ site }) => site === value.site) : areas;
  const rooms = offered.find(({ id }) => id === value.area)?.rooms ?? [];
  const none = (label: string) => [NO_PLACE, t(label)] as const;
  const byAdministrator = ['', t('compte_choix_admin')] as const;
  const areaChoices: Choices<number> = [none('choose_an_area'), ...offered.map(({ id, name, isRestricted }) => [id, isRestricted ? `${name} (${t('restricted')})` : name] as const)];
  const roomChoices: Choices<number> = [
    ...Object.entries(AREA_VIEWS)
      .map(([view, label]) => [Number(view), t(label)] as const)
      .sort(([a], [b]) => b - a),
    ...rooms.map(({ id, name }) => [id, `${name} ${t('display_week')}`] as const),
  ];

  return (
    <Card title={t('admin_user_parametres_affichage')} icon="user-gear" className="col-12">
      <SelectField
        id="p_area_list_format"
        label={t('explain_area_list_format')}
        columns={COLUMNS}
        choices={Object.entries(LIST_TYPES).map(([type, label]) => [type, t(label)])}
        value={value.listType}
        onChange={(listType) => change({ listType })}
      />
      {sites && (
        <SelectField
          id="p_id_site"
          label={t('default_site')}
          columns={COLUMNS}
          choices={[none('choose_a_site'), ...sites.map(({ id, name }) => [id, name] as const)]}
          value={value.site}
          onChange={(site) => change({ site, area: NO_PLACE, room: NO_PLACE })}
        />
      )}
      <SelectField
        id="p_id_area"
        label={t('default_area')}
        columns={COLUMNS}
        choices={areaChoices}
        value={value.area}
        onChange={(area) => change({ area, room: Math.min(value.room, NO_PLACE) })}
      />
      <SelectField id="p_id_room" label={t('default_room')} columns={COLUMNS} choices={roomChoices} value={value.room} onChange={(room) => change({ room })} />
      <SelectField
        id="p_default_css"
        label={t('explain_css')}
        columns={COLUMNS}
        choices={[byAdministrator, ...themes.map(({ id, name }) => [id, name] as const)]}
        value={value.theme}
        onChange={(theme) => change({ theme })}
      />
      <SelectField
        id="p_default_language"
        label={t('choose_language')}
        columns={COLUMNS}
        choices={[byAdministrator, ...locales.map(({ code, name }) => [code, name] as const)]}
        value={value.locale}
        onChange={(locale) => change({ locale })}
      />
    </Card>
  );
}
