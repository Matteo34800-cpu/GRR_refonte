import type { ReactNode } from 'react';

interface Props {
  /** Celui du champ. */
  id: string;
  label: ReactNode;
  isWide?: boolean;
  children: ReactNode;
}

/** Une ligne d'une carte : l'intitulé, puis le champ. */
export function Field({ id, label, isWide = false, children }: Props) {
  const width = isWide ? 5 : 4;
  return (
    <div className="row mb-2">
      <label className={`col-sm-${width} col-form-label`} htmlFor={id}>
        {label}
      </label>
      <div className={`col-sm-${12 - width}`}>{children}</div>
    </div>
  );
}
