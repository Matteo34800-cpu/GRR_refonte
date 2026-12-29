import { useI18n } from '../../../shared/i18n/i18n';
import type { CustomField } from './api';
import { Checkbox, Field } from './Field';

interface Props {
  field: CustomField;
  value: string;
  error: string | undefined;
  onChange: (value: string) => void;
}

/** Champ ajouté par l'administrateur du domaine. */
export function CustomFieldInput({ field, value, error, onChange }: Props) {
  const { t } = useI18n();
  const id = `addon_${field.id}`;
  const common = { id, value, onChange: (event: { target: { value: string } }) => onChange(event.target.value) };
  const invalid = error ? ' is-invalid' : '';
  const checked = value.split('|');

  return (
    <Field
      label={field.name}
      htmlFor={field.type === 'checkboxes' ? undefined : id}
      isRequired={field.isRequired}
      isTall={field.type === 'longText'}
      error={error}
    >
      {field.type === 'text' && <input className={`form-control${invalid}`} {...common} />}
      {field.type === 'longText' && <textarea className={`form-control${invalid}`} rows={3} {...common} />}
      {field.type === 'number' && <input className={`form-control custom-number${invalid}`} type="number" step="any" {...common} />}
      {field.type === 'choice' && (
        <select className={`form-select w-auto${invalid}`} {...common}>
          {(field.isRequired || value === '') && <option value="">{field.isRequired ? t('choose') : ''}</option>}
          {field.choices.map((choice) => (
            <option key={choice}>{choice}</option>
          ))}
        </select>
      )}
      {field.type === 'checkboxes' &&
        field.choices.map((choice, index) => (
          <Checkbox
            key={choice}
            id={`${id}_${index}`}
            isInline
            label={choice}
            checked={checked.includes(choice)}
            // Garde l'ordre des choix, quel que soit celui des clics
            onChange={(isChecked) => onChange(field.choices.filter((other) => (other === choice ? isChecked : checked.includes(other))).join('|'))}
          />
        ))}
    </Field>
  );
}
