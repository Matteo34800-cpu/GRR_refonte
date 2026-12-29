import { useEffect, useRef, useState, useSyncExternalStore } from 'react';

import { useI18n } from '../../shared/i18n/i18n';
import './app-installation.css';
import { getState, install, subscribe } from './browserInstallation';

const STORAGE_KEY = 'grr-install-dismissed-until';
const DISMISSED_FOR = 30 * 24 * 60 * 60 * 1000;
const DELAY = 2500;

/** Propose d'installer GRR comme une application : tout de suite si le navigateur le permet, sinon après un instant avec un mode d'emploi. */
export function AppInstallation() {
  const { prompt, isInstalled } = useSyncExternalStore(subscribe, getState);
  const [isDismissed, setIsDismissed] = useState(() => Number(localStorage.getItem(STORAGE_KEY) ?? 0) > Date.now());
  const [isLate, setIsLate] = useState(false);
  const help = useRef<HTMLDialogElement>(null);

  useEffect(() => {
    if (window.isSecureContext && 'serviceWorker' in navigator) {
      navigator.serviceWorker.register('/service-worker.js').catch((error: unknown) => console.error('GRR service worker registration failed.', error));
    }
    const timer = setTimeout(() => setIsLate(true), DELAY);
    return () => clearTimeout(timer);
  }, []);

  const tryInstall = async () => {
    if (await install()) {
      setIsDismissed(true);
    } else {
      help.current?.showModal();
    }
  };
  const dismiss = () => {
    localStorage.setItem(STORAGE_KEY, String(Date.now() + DISMISSED_FOR));
    setIsDismissed(true);
  };

  return (
    <>
      <link rel="manifest" href="/manifest.webmanifest" />
      {!isInstalled && !isDismissed && (isLate || prompt) && <Banner onInstall={() => void tryInstall()} onDismiss={dismiss} />}
      <HelpDialog ref={help} />
    </>
  );
}

function Banner({ onInstall, onDismiss }: { onInstall: () => void; onDismiss: () => void }) {
  const { t } = useI18n();
  return (
    <div className="grr-install-banner" aria-live="polite">
      <div className="grr-install-banner__copy">
        <strong>{t('pwa_install_title')}</strong>
        <p>{t('pwa_install_description')}</p>
      </div>
      <div className="grr-install-banner__actions">
        <button type="button" className="grr-install-button" onClick={onInstall}>
          {t('pwa_install_button')}
        </button>
        <button type="button" className="grr-install-later" onClick={onDismiss}>
          {t('pwa_install_later')}
        </button>
      </div>
    </div>
  );
}

function HelpDialog({ ref }: { ref: React.RefObject<HTMLDialogElement | null> }) {
  const { t } = useI18n();
  return (
    <dialog ref={ref} className="grr-install-dialog" aria-label={t('pwa_install_instructions')}>
      <form method="dialog">
        <button className="grr-install-dialog__close" aria-label={t('pwa_install_close')}>
          &times;
        </button>
        <h2>{t('pwa_install_instructions')}</h2>
        <section>
          <h3>{t('pwa_install_windows_title')}</h3>
          <p>{t('pwa_install_windows_steps')}</p>
        </section>
        <section>
          <h3>{t('pwa_install_android_title')}</h3>
          <p>{t('pwa_install_android_steps')}</p>
        </section>
        <button className="grr-install-button">{t('pwa_install_close')}</button>
      </form>
    </dialog>
  );
}
