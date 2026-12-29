import { useState } from 'react';

export interface Binding<Value> {
  value: Value;
  onChange: (value: Value) => void;
}

export interface Form<Values> {
  values: Values;
  /** À donner à un champ : sa valeur et de quoi la changer. */
  bind: <Name extends keyof Values>(name: Name) => Binding<Values[Name]>;
  change: (values: Partial<Values>) => void;
}

/** Valeurs d'un formulaire en cours de saisie. */
export function useForm<Values extends object>(initial: Values): Form<Values> {
  const [values, setValues] = useState(initial);
  const change = (changes: Partial<Values>) => setValues((current) => ({ ...current, ...changes }));
  return {
    values,
    change,
    bind: (name) => ({ value: values[name], onChange: (value) => setValues((current) => ({ ...current, [name]: value })) }),
  };
}
