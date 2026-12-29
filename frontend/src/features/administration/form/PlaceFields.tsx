import { useI18n } from '../../../shared/i18n/i18n';
import type { Account } from '../../account/api';
import { AREA_VIEWS, NO_PLACE } from '../../account/preferences';
import { SelectField, type Choices } from './fields';

interface Places {
  site: number;
  area: number;
  room: number;
}

interface Props extends Pick<Account, 'sites' | 'areas'> {
  value: Places;
  onChange: (changes: Partial<Places>) => void;
  columns?: [number, number];
}

/** Planning ouvert en premier. Choisir un site ou un domaine remet à zéro ce qui en dépend. */
export function PlaceFields({ sites, areas, value, onChange, columns }: Props) {
  const { t } = useI18n();
  const offered = sites ? areas.filter(({ site }) => site === value.site) : areas;
  const rooms = offered.find(({ id }) => id === value.area)?.rooms ?? [];
  const none = (label: string) => [NO_PLACE, t(label)] as const;
  const areaChoices: Choices<number> = [none('choose_an_area'), ...offered.map(({ id, name, isRestricted }) => [id, isRestricted ? `${name} (${t('restricted')})` : name] as const)];
  const roomChoices: Choices<number> = [
    ...Object.entries(AREA_VIEWS)
      .map(([view, label]) => [Number(view), t(label)] as const)
      .sort(([a], [b]) => b - a),
    ...rooms.map(({ id, name }) => [id, `${name} ${t('display_week')}`] as const),
  ];
  return (
    <>
      {sites && (
        <SelectField
          id="p_id_site"
          label={t('default_site')}
          columns={columns}
          choices={[none('choose_a_site'), ...sites.map(({ id, name }) => [id, name] as const)]}
          value={value.site}
          onChange={(site) => onChange({ site, area: NO_PLACE, room: NO_PLACE })}
        />
      )}
      <SelectField
        id="p_id_area"
        label={t('default_area')}
        columns={columns}
        choices={areaChoices}
        value={value.area}
        onChange={(area) => onChange({ area, room: Math.min(value.room, NO_PLACE) })}
      />
      <SelectField id="p_id_room" label={t('default_room')} columns={columns} choices={roomChoices} value={value.room} onChange={(room) => onChange({ room })} />
    </>
  );
}
