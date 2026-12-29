import type { ReactNode } from 'react';

export function SuccessMessage({ children }: { children: ReactNode }) {
  return (
    <div className="alert alert-success alert-dismissible" role="status">
      <h4>
        <i className="icon fa fa-check" aria-hidden="true" />
      </h4>
      {children}
    </div>
  );
}
