import type { ReactNode } from 'react';

interface FieldProps {
  label?: ReactNode;
  /** Champ désigné par le libellé ; sans lui, le libellé est un simple texte. */
  htmlFor?: string;
  isRequired?: boolean;
  isTall?: boolean;
  error?: string;
  children: ReactNode;
}

/** Une ligne du formulaire : libellé à gauche, champ à droite. */
export function Field({ label, htmlFor, isRequired = false, isTall = false, error, children }: FieldProps) {
  const text = (
    <>
      {label}
      {isRequired && <RequiredMark />}
    </>
  );
  return (
    <div className={`ligne-champ${isTall ? ' ligne-champ-haut' : ''}`}>
      {htmlFor ? (
        <label htmlFor={htmlFor} className="libelle">
          {text}
        </label>
      ) : (
        <span className="libelle">{text}</span>
      )}
      <div className="d-flex flex-wrap align-items-center gap-2">
        {children}
        <FieldError message={error} />
      </div>
    </div>
  );
}

export function RequiredMark() {
  return <span className="text-danger"> *</span>;
}

export function FieldError({ message }: { message: string | undefined }) {
  return message ? <div className="invalid-feedback">{message}</div> : null;
}

interface CheckboxProps {
  id: string;
  label: ReactNode;
  checked: boolean;
  onChange: (checked: boolean) => void;
  isInline?: boolean;
}

export function Checkbox({ id, label, checked, onChange, isInline = false }: CheckboxProps) {
  return (
    <div className={`form-check mb-0${isInline ? ' form-check-inline' : ''}`}>
      <input className="form-check-input" id={id} type="checkbox" checked={checked} onChange={(event) => onChange(event.target.checked)} />
      <label className="form-check-label" htmlFor={id}>
        {label}
      </label>
    </div>
  );
}
