import { useState, type InputHTMLAttributes, type ReactNode } from 'react';

import { useI18n } from '../../../shared/i18n/i18n';
import type { Binding } from './useForm';

interface RowProps {
  /** Identifiant du champ : la recherche de l'administration y mène. */
  id: string;
  label: ReactNode;
  /** Largeurs de l'intitulé et du champ, sur 12. */
  columns?: [number, number];
  /** Renvoi à une note sous le formulaire. */
  note?: string;
  tooltip?: string;
  isLight?: boolean;
}

/** Une ligne d'un formulaire : l'intitulé, puis le champ. Sans « id », l'intitulé désigne un groupe de cases. */
export function FormRow({ id, label, columns = [4, 8], note, tooltip, isLight = false, children }: Omit<RowProps, 'id'> & { id?: string; children: ReactNode }) {
  return (
    <div className="form-group row">
      <label className={`col-sm-${columns[0]} col-form-label ${isLight ? 'font-weight-normal' : ''}`} htmlFor={id}>
        {label}
        {note && <sup> {note}</sup>}
        {tooltip && (
          <>
            {' '}
            <i className="fas fa-info-circle text-info" title={tooltip} />
          </>
        )}
      </label>
      <div className={`col-sm-${columns[1]}`}>{children}</div>
    </div>
  );
}

type InputProps = Omit<InputHTMLAttributes<HTMLInputElement>, 'id' | 'value' | 'onChange'>;

export function TextField({ id, label, columns, note, tooltip, isLight, value, onChange, ...input }: RowProps & Binding<string> & InputProps) {
  return (
    <FormRow {...{ id, columns, note, tooltip, isLight }} label={input.required ? <>{label} *</> : label}>
      <input {...input} id={id} type={input.type ?? 'text'} className={`form-control ${input.className ?? ''}`} value={value} onChange={(event) => onChange(event.target.value)} />
    </FormRow>
  );
}

export function NumberField({ id, label, columns, note, tooltip, isLight, value, onChange, ...input }: RowProps & Binding<number> & InputProps) {
  // Pendant la saisie, ce qui est tapé n'est pas toujours un nombre : « - », ou rien quand on le remplace
  const [text, setText] = useState<string | null>(null);
  return (
    <FormRow {...{ id, label, columns, note, tooltip, isLight }}>
      <input
        {...input}
        required
        id={id}
        type="number"
        className="form-control"
        value={text ?? value}
        onBlur={() => setText(null)}
        onChange={(event) => {
          setText(event.target.value);
          onChange(Number(event.target.value));
        }}
      />
    </FormRow>
  );
}

export type Choices<Value> = readonly (readonly [Value, string])[];

/** Les valeurs peuvent être des nombres : l'indice du choix sert de valeur dans la page. */
export function SelectField<Value extends string | number | boolean | null>({ id, label, columns, note, tooltip, isLight, value, onChange, choices }: RowProps & Binding<Value> & { choices: Choices<Value> }) {
  return (
    <FormRow {...{ id, label, columns, note, tooltip, isLight }}>
      <Select {...{ id, value, onChange, choices }} />
    </FormRow>
  );
}

export function Select<Value extends string | number | boolean | null>({ value, onChange, choices, id, isDisabled = false, className = 'form-control', 'aria-label': ariaLabel }: Binding<Value> & { id?: string; isDisabled?: boolean; 'aria-label'?: string; className?: string; choices: Choices<Value> }) {
  return (
    <select id={id} disabled={isDisabled} aria-label={ariaLabel} className={className} value={choices.findIndex(([choice]) => choice === value)} onChange={(event) => onChange((choices[Number(event.target.value)] as readonly [Value, string])[0])}>
      {choices.map(([, name], index) => (
        <option key={index} value={index}>
          {name}
        </option>
      ))}
    </select>
  );
}

interface SwitchProps extends Binding<boolean> {
  id: string;
  label: ReactNode;
  /** Nom lu par les lecteurs d’écran, quand l’intitulé est vide. */
  ariaLabel?: string;
  help?: ReactNode;
  className?: string;
  isStrong?: boolean;
  isDisabled?: boolean;
}

interface CheckboxProps extends SwitchProps {
  /** Couleur de la case une fois cochée, quand le choix a des conséquences. */
  color?: 'warning' | 'danger';
}

export function Switch({ id, label, ariaLabel, help, className = '', isStrong = false, isDisabled = false, value, onChange }: SwitchProps) {
  return (
    <div className="form-group">
      <div className={`custom-control custom-switch ${className}`}>
        <input type="checkbox" className="custom-control-input" id={id} aria-label={ariaLabel} checked={value} disabled={isDisabled} onChange={(event) => onChange(event.target.checked)} />
        <label className={`custom-control-label ${isStrong ? '' : 'font-weight-normal'}`} htmlFor={id}>
          {label}
        </label>
      </div>
      {help && <small className="form-text text-muted">{help}</small>}
    </div>
  );
}

/** Case à cocher simple, avec son intitulé à droite. */
export function Checkbox({ id, label, isStrong = false, isDisabled = false, color, value, onChange }: CheckboxProps) {
  return (
    <div className="custom-control custom-checkbox">
      <input type="checkbox" className={`custom-control-input ${color ? `custom-control-input-${color}` : ''}`} id={id} checked={value} disabled={isDisabled} onChange={(event) => onChange(event.target.checked)} />
      <label className={`custom-control-label ${isStrong ? '' : 'font-weight-normal'}`} htmlFor={id}>
        {label}
      </label>
    </div>
  );
}

/** Boutons radio, un par ligne. */
export function RadioChoices<Value extends string | number | boolean>({ id, value, onChange, choices, isStrong = false }: Binding<Value> & { id: string; choices: Choices<Value>; isStrong?: boolean }) {
  return choices.map(([choice, name], index) => (
    <div key={index} className="custom-control custom-radio">
      <input type="radio" className="custom-control-input" id={index === 0 ? id : `${id}_${index}`} name={id} checked={choice === value} onChange={() => onChange(choice)} />
      <label className={`custom-control-label ${isStrong ? '' : 'font-weight-normal'}`} htmlFor={index === 0 ? id : `${id}_${index}`}>
        {name}
      </label>
    </div>
  ));
}

const HEXADECIMAL = '#[0-9a-fA-F]{6}';

export function ColorField({ id, label, columns, isLight, value, onChange }: RowProps & { label: string } & Binding<string>) {
  return (
    <FormRow {...{ id, label, columns, isLight }}>
      <div className="input-group">
        <input id={id} type="text" className="form-control" pattern={HEXADECIMAL} required value={value} onChange={(event) => onChange(event.target.value)} />
        <div className="input-group-append">
          <input
            type="color"
            className="form-control-color input-group-text"
            aria-label={label}
            title={label}
            value={new RegExp(`^${HEXADECIMAL}$`).test(value) ? value : '#000000'}
            onChange={(event) => onChange(event.target.value)}
          />
        </div>
      </div>
    </FormRow>
  );
}

const LEVEL_NAMES = [0, 1, 2, 3, 4, 5, 6];

/** Niveaux de droits, de n'importe qui à l'administrateur général. */
export function useLevelChoices(levels: number[] = LEVEL_NAMES, { hasSites = true, zeroIsNobody = false } = {}): Choices<number> {
  const { t } = useI18n();
  return levels.filter((level) => hasSites || level !== 5).map((level) => [level, level === 0 && zeroIsNobody ? t('personne') : t(`visu_fiche_description${level}`)]);
}
