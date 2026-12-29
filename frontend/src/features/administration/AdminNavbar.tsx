import { useEffect, useRef, useState } from 'react';

import { useConfig } from '../../shared/api/config';
import { useI18n } from '../../shared/i18n/i18n';
import { openPage, signOut, useCurrentUser } from '../authentication/session';
import { AdminSearch } from './AdminSearch';

/** Le planning a ses propres feuilles de style : les liens qui y mènent rechargent la page. */
export function AdminNavbar({ onToggleMenu }: { onToggleMenu: () => void }) {
  const { t } = useI18n();
  const { loginDisabled } = useConfig();
  return (
    <nav className="main-header navbar navbar-expand navbar-white navbar-light">
      <ul className="navbar-nav">
        <li className="nav-item">
          <button type="button" className="nav-link" aria-label="Menu" onClick={onToggleMenu}>
            <i className="fas fa-bars" />
          </button>
        </li>
        <li className="nav-item d-none d-sm-inline-block">
          <a href="/" className="nav-link">
            {t('retour_planning')}
          </a>
        </li>
      </ul>
      <AdminSearch />
      <ul className="navbar-nav ml-auto">
        {loginDisabled && (
          <li className="nav-item">
            <span className="nav-link text-danger">{t('admin_layout_connexions_desactivees')}</span>
          </li>
        )}
        <AccountMenu />
        <li className="nav-item">
          <a className="nav-link" href="https://devome.com/GRR/DOC/" target="_blank" rel="noreferrer" aria-label={t('help')}>
            <i className="fas fa-circle-info" />
          </a>
        </li>
        <li className="nav-item">
          <button type="button" className="nav-link" aria-label="Plein écran" onClick={() => void (document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen())}>
            <i className="fas fa-expand-arrows-alt" />
          </button>
        </li>
      </ul>
    </nav>
  );
}

function AccountMenu() {
  const { t } = useI18n();
  const user = useCurrentUser();
  const { authenticationRequired } = useConfig();
  const [isOpen, setIsOpen] = useState(false);
  const menu = useRef<HTMLLIElement>(null);

  useEffect(() => {
    const close = (event: MouseEvent) => {
      if (!menu.current?.contains(event.target as Node)) {
        setIsOpen(false);
      }
    };
    document.addEventListener('click', close);
    return () => document.removeEventListener('click', close);
  }, []);

  return (
    <li ref={menu} className="nav-item dropdown">
      <button type="button" className="nav-link dropdown-toggle" aria-haspopup="true" aria-expanded={isOpen} onClick={() => setIsOpen(!isOpen)}>
        <i className="fas fa-user mr-1" />
        {user?.firstName} {user?.lastName}
      </button>
      <div className={`dropdown-menu dropdown-menu-right ${isOpen ? 'show' : ''}`}>
        <a className="dropdown-item" href="/account?pc=moncompte">
          <i className="fas fa-user-cog mr-2" />
          {t('manage_my_account')}
        </a>
        <div className="dropdown-divider" />
        <button type="button" className="dropdown-item text-danger" onClick={() => void signOut(authenticationRequired).then(openPage)}>
          <i className="fas fa-sign-out-alt mr-2" />
          {t('disconnect')}
        </button>
      </div>
    </li>
  );
}
