import { useI18n } from '../../../shared/i18n/i18n';
import type { AreaOptions, BookingFormData, BookingValues } from './api';
import { Field } from './Field';

interface Props {
  form: BookingFormData;
  area: AreaOptions;
  values: BookingValues;
  error: string | undefined;
  onChange: (changes: Partial<BookingValues>) => void;
}

/** Domaine et ressources. On peut réserver plusieurs ressources du même domaine en une fois. */
export function RoomFields({ form, area, values, error, onChange }: Props) {
  const { t } = useI18n();
  return (
    <>
      <Field label={t('match_area')} htmlFor="areas">
        <select
          className="form-select w-auto"
          id="areas"
          value={area.id}
          onChange={(event) => {
            const chosen = form.areas.find(({ id }) => id === Number(event.target.value))!;
            // Les types ne sont pas les mêmes d'un domaine à l'autre
            const keepsType = chosen.types.some(({ letter }) => letter === values.type);
            onChange({ roomIds: [chosen.rooms[0]!.id], ...(keepsType ? {} : { type: null }) });
          }}
        >
          {form.areas.map(({ id, name }) => (
            <option key={id} value={id}>
              {name}
            </option>
          ))}
        </select>
      </Field>
      <Field label={t('rooms')} htmlFor="rooms" error={error}>
        <div>
          <select
            className="form-select w-auto room-list"
            id="rooms"
            multiple
            size={Math.min(form.roomListSize, area.rooms.length)}
            value={values.roomIds.map(String)}
            onChange={(event) => onChange({ roomIds: Array.from(event.target.selectedOptions, ({ value }) => Number(value)) })}
          >
            {area.rooms.map(({ id, name, description }) => (
              <option key={id} value={id} title={description}>
                {name}
              </option>
            ))}
          </select>
          <small className="form-text text-muted d-block">{t('ctrl_click')}</small>
        </div>
      </Field>
    </>
  );
}
