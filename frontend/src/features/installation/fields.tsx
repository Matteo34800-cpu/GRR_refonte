import type { FormEvent, InputHTMLAttributes, ReactNode } from 'react';

import { ApiError } from '../../shared/api/client';
import { Card } from '../administration/form/Card';
import { FormRow } from '../administration/form/fields';
import type { Binding } from '../administration/form/useForm';
import { useTexts } from './texts';

const COLUMNS: [number, number] = [5, 7];

interface FieldProps {
  id: string;
  label: string;
  help?: string;
}

type InputProps = Omit<InputHTMLAttributes<HTMLInputElement>, 'id' | 'value' | 'onChange'>;

export function Field({ id, label, help, value, onChange, ...input }: FieldProps & Binding<string> & InputProps) {
  return (
    <FormRow id={id} columns={COLUMNS} label={input.required ? `${label} *` : label}>
      <input type="text" {...input} id={id} className="form-control" value={value} onChange={(event) => onChange(event.target.value)} />
      {help && <small className="form-text text-muted">{help}</small>}
    </FormRow>
  );
}

export function Choice({ id, label, help, value, onChange, children }: FieldProps & Binding<string> & { children: ReactNode }) {
  return (
    <FormRow id={id} columns={COLUMNS} label={label}>
      <select id={id} className="form-control" value={value} onChange={(event) => onChange(event.target.value)}>
        {children}
      </select>
      {help && <small className="form-text text-muted">{help}</small>}
    </FormRow>
  );
}

export function Message({ type, title, children }: { type: 'success' | 'danger'; title: string; children: ReactNode }) {
  return (
    <div className={`alert alert-${type}`} role={type === 'danger' ? 'alert' : 'status'}>
      <h5>
        <i className={`icon fas fa-${type === 'success' ? 'check' : 'exclamation-triangle'}`} /> {title}
      </h5>
      {children}
    </div>
  );
}

/** Refus du serveur, avec la cause technique quand il la donne. */
export function Refusal({ title, error }: { title: string; error: Error }) {
  const t = useTexts();
  const reason = error instanceof ApiError ? (error.details as { reason?: string } | undefined)?.reason : undefined;
  return (
    <Message type="danger" title={title}>
      {t(error.message, error instanceof ApiError ? error.params : {})}
      {reason && (
        <p className="mb-0">
          <code className="text-white">{reason}</code>
        </p>
      )}
    </Message>
  );
}

/** Une étape : son formulaire et le bouton qui mène à la suivante. */
export function StepForm({ title, isPending, onSubmit, children }: { title: string; isPending: boolean; onSubmit: () => void; children: ReactNode }) {
  const t = useTexts();
  const submit = (event: FormEvent) => {
    event.preventDefault();
    onSubmit();
  };
  return (
    <form onSubmit={submit}>
      <Card
        title={title}
        className="card-primary"
        footer={
          <div className="text-right">
            <button className="btn btn-primary" type="submit" disabled={isPending}>
              {isPending && <i className="fas fa-spinner fa-spin" />} {t('suivant')}
            </button>
          </div>
        }
      >
        {children}
      </Card>
    </form>
  );
}
