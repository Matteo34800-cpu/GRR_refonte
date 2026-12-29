import { useEffect, useId, useRef, useState, type ReactNode } from 'react';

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

  useEffect(() => {
    if (!open) {
      return;
    }
    const onClick = (event: MouseEvent) => {
      if (!container.current?.contains(event.target as Node)) {
        setOpen(false);
      }
    };
    const onKeyDown = (event: KeyboardEvent) => {
      if (event.key === 'Escape') {
        setOpen(false);
        button.current?.focus();
      }
    };
    document.addEventListener('click', onClick);
    document.addEventListener('keydown', onKeyDown);
    return () => {
      document.removeEventListener('click', onClick);
      document.removeEventListener('keydown', onKeyDown);
    };
  }, [open]);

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
