import type { ReactNode } from 'react';

import './field-problem.css';

/** Message sous un champ mal rempli. */
export function FieldProblem({ children }: { children: ReactNode }) {
  return children ? (
    <div className="invalid-feedback" role="alert">
      {children}
    </div>
  ) : null;
}
