import { useI18n } from '../../../shared/i18n/i18n';
import { Checkbox } from './fields';

export interface CheckboxGroup {
  title?: string;
  options: { id: number; name: string }[];
}

interface Props {
  /** Début de l'identifiant de chaque case. */
  id: string;
  groups: CheckboxGroup[];
  value: number[];
  onChange: (checked: number[]) => void;
}

/** Cases à cocher, avec une case « Tout cocher » dès qu'il y en a plusieurs. */
export function CheckboxList({ id, groups, value, onChange }: Props) {
  const { t } = useI18n();
  const all = groups.flatMap(({ options }) => options.map((option) => option.id));
  return (
    <>
      {all.length > 1 && (
        <div className="mb-2 font-italic">
          <Checkbox isStrong id={`${id}_all`} label={t('admin_reservation_bloc_tout_cocher')} value={all.every((option) => value.includes(option))} onChange={(isChecked) => onChange(isChecked ? all : [])} />
        </div>
      )}
      {groups.map(({ title, options }, index) => (
        <div key={index}>
          {title && <p className="font-weight-bold mb-1 mt-2">{title}</p>}
          {options.map((option) => (
            <Checkbox
              isStrong
              key={option.id}
              id={`${id}_${option.id}`}
              label={option.name}
              value={value.includes(option.id)}
              onChange={(isChecked) => onChange(isChecked ? [...value, option.id] : value.filter((other) => other !== option.id))}
            />
          ))}
        </div>
      ))}
    </>
  );
}
