import { useId, useRef, useState, type ReactNode } from 'react';

import { useDismiss } from './useDismiss';

interface Props {
  className?: string;
  title?: string;
  label: ReactNode;
  children: ReactNode;
}

/** Menu déroulant du bandeau : se ferme au clic à l'extérieur ou avec Échap. */
export function Dropdown({ className = '', title, label, children }: Props) {
  const [open, setOpen] = useState(false);
  const container = useRef<HTMLDivElement>(null);
  const button = useRef<HTMLButtonElement>(null);
  const menuId = useId();

  useDismiss(container, open, (reason) => {
    setOpen(false);
    if (reason === 'escape') {
      button.current?.focus();
    }
  });

  return (
    <div ref={container} className={`grr-dropdown ${className} ${open ? 'is-open' : ''}`}>
      <button
        ref={button}
        type="button"
        className="grr-header__link grr-dropdown__toggle"
        aria-expanded={open}
        aria-haspopup="true"
        aria-controls={menuId}
        title={title}
        onClick={() => setOpen(!open)}
      >
        {label}
        <Icon name="chevron-down" className="grr-dropdown__caret" />
      </button>
      <div id={menuId} className="grr-dropdown__menu">
        {children}
      </div>
    </div>
  );
}

export function Icon({ name, className = '' }: { name: string; className?: string }) {
  return <i className={`fa-solid fa-${name} ${className}`} aria-hidden="true" />;
}
