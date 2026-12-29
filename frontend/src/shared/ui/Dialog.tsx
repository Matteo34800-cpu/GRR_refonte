import { useEffect, useRef, type ReactNode } from 'react';
import { createPortal } from 'react-dom';

import { useI18n } from '../i18n/i18n';
import './dialog.css';

interface DialogProps {
  label: string;
  onClose: () => void;
  /** Boutons du bas ; sans eux, un simple bouton « Fermer ». */
  footer?: ReactNode;
  isWide?: boolean;
  children: ReactNode;
}

/** Fenêtre par-dessus la page : se ferme avec son bouton, Échap ou un clic à l'extérieur. */
export function Dialog({ label, onClose, footer, isWide = false, children }: DialogProps) {
  const { t } = useI18n();
  const dialog = useRef<HTMLDialogElement>(null);

  useEffect(() => dialog.current?.showModal(), []);

  return createPortal(
    <dialog
      ref={dialog}
      className={`grr-dialog ${isWide ? 'is-wide' : ''}`}
      aria-label={label}
      onClose={onClose}
      onClick={(event) => {
        // Les événements remontent aussi à travers le portail, jusqu'à la page qui a ouvert la fenêtre
        event.stopPropagation();
        if (event.target === dialog.current) {
          onClose();
        }
      }}
    >
      <div className="grr-dialog-content">
        {children}
        {footer ?? (
          <button type="button" className="btn btn-primary" onClick={onClose}>
            {t('fermer')}
          </button>
        )}
      </div>
    </dialog>,
    document.body,
  );
}
