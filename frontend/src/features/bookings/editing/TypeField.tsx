import { useI18n } from '../../../shared/i18n/i18n';
import type { AreaOptions, BookingValues, RoomOption } from './api';
import { forgetDefault, saveDefault } from './defaults';
import { Field } from './Field';
import { chosenType } from './values';

interface Props {
  area: AreaOptions;
  room: RoomOption;
  values: BookingValues;
  error: string | undefined;
  onChange: (changes: Partial<BookingValues>) => void;
}

export function TypeField({ area, room, values, error, onChange }: Props) {
  const { t } = useI18n();
  const chosen = chosenType(area, room, values);
  if (area.types.length <= 1) {
    return <Field label={t('type')}>{area.types[0]?.name ?? '??'}</Field>;
  }
  return (
    <Field label={t('type')} htmlFor="type" isRequired error={error}>
      <select
        id="type"
        className={`form-select w-auto${error ? ' is-invalid' : ''}`}
        value={chosen}
        onChange={(event) => {
          forgetDefault('type');
          onChange({ type: event.target.value });
        }}
      >
        <option value="">{t('choose')}</option>
        {area.types.map(({ letter, name }) => (
          <option key={letter} value={letter}>
            {name}
          </option>
        ))}
      </select>
      {room.canChooseBeneficiary && (
        <button type="button" className="btn btn-primary btn-sm" disabled={chosen === ''} onClick={() => saveDefault('type', chosen)}>
          {t('definir_par_defaut')}
        </button>
      )}
    </Field>
  );
}
