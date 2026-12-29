import { createContext, useCallback, useContext, useMemo, useState, type ReactNode } from 'react';

import { ApiError } from '../../shared/api/client';
import { useI18n } from '../../shared/i18n/i18n';

type Level = 'success' | 'info' | 'warning' | 'error';

interface Toasts {
  show: (level: Level, message: string) => void;
  /** « Les modifications ont été enregistrées » */
  saved: () => void;
  failed: (error: Error) => void;
}

const DURATION = 5000;
const ToastContext = createContext<Toasts | null>(null);

/** Messages brefs en haut à droite, après un enregistrement. */
export function ToastProvider({ children }: { children: ReactNode }) {
  const { t } = useI18n();
  const [toasts, setToasts] = useState<{ id: number; level: Level; message: string }[]>([]);
  const show = useCallback((level: Level, message: string) => {
    const id = Date.now() + Math.random();
    const remove = () => setToasts((current) => current.filter((toast) => toast.id !== id));
    setToasts((current) => [...current, { id, level, message }]);
    setTimeout(remove, DURATION);
  }, []);
  const value = useMemo<Toasts>(
    () => ({
      show,
      saved: () => show('success', t('message_records')),
      failed: (error) => show('error', t(error.message, error instanceof ApiError ? error.params : {})),
    }),
    [show, t],
  );
  return (
    <ToastContext value={value}>
      {children}
      <div id="toast-container" className="toast-top-right" aria-live="polite">
        {toasts.map(({ id, level, message }) => (
          <div key={id} className={`toast toast-${level}`} style={{ opacity: 1 }} role={level === 'error' ? 'alert' : 'status'}>
            <div className="toast-message">{message}</div>
          </div>
        ))}
      </div>
    </ToastContext>
  );
}

export function useToasts(): Toasts {
  const toasts = useContext(ToastContext);
  if (!toasts) {
    throw new Error("useToasts doit être appelé à l'intérieur de ToastProvider");
  }
  return toasts;
}
