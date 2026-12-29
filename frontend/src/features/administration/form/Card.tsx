import type { ReactNode } from 'react';

interface Props {
  title: ReactNode;
  icon?: string;
  className?: string;
  tools?: ReactNode;
  footer?: ReactNode;
  children: ReactNode;
}

export function Card({ title, icon, className = 'card-primary card-outline', tools, footer, children }: Props) {
  return (
    <div className={`card ${className}`}>
      <div className="card-header">
        <h3 className="card-title">
          {icon && <i className={`fas fa-${icon}`} />} {title}
        </h3>
        {tools && <div className="card-tools">{tools}</div>}
      </div>
      <div className="card-body">{children}</div>
      {footer && <div className="card-footer">{footer}</div>}
    </div>
  );
}
