import { useState } from 'react';
import { Link } from 'react-router';

import { useSession, type Session } from '../../features/authentication/session';
import { LoginLink, ModuleContent } from '../../features/modules/ModuleContent';
import { useConfig } from '../../shared/api/config';
import { useI18n } from '../../shared/i18n/i18n';
import { CustomLinks } from '../../shared/ui/CustomLinks';
import { Icon } from '../../shared/ui/Dropdown';
import { Html } from '../../shared/ui/Html';
import { AccountMenu } from './AccountMenu';
import { LanguageMenu } from './LanguageMenu';
import { TodoLinks } from './TodoLinks';

const COLLAPSED_COOKIE = /(?:^|;\s*)grr_header=collapsed(?:;|$)/;

/** Bandeau commun à toutes les pages. Le choix de le masquer est mémorisé un an, dans le même cookie que l'ancienne version. */
export function Header() {
  const config = useConfig();
  const session = useSession();
  const { t } = useI18n();
  const [collapsed, setCollapsed] = useState(() => COLLAPSED_COOKIE.test(document.cookie));
  const [navOpen, setNavOpen] = useState(false);
  const toggleLabel = t(collapsed ? 'show_header' : 'hide_header');

  const toggle = () => {
    document.cookie = `grr_header=${collapsed ? 'expanded' : 'collapsed'}; path=/; max-age=31536000; SameSite=Lax`;
    setCollapsed(!collapsed);
  };

  return (
    <header className={`grr-header ${collapsed ? 'is-collapsed' : ''}`}>
      <div id="grr-header-panel" className="grr-header__panel">
        <div className="grr-header__bar">
          <div className="grr-header__brand">
            {config.logo && (
              <Link className="grr-header__logo" to="/">
                <img src={config.logo} alt={config.company} />
              </Link>
            )}
            <div className="grr-header__title">
              <Link className="grr-header__company" to="/">
                {config.company}
              </Link>
            </div>
            <button
              type="button"
              className="grr-header__menu-toggle"
              aria-expanded={navOpen}
              aria-controls="grr-header-nav"
              title="Menu"
              onClick={() => setNavOpen(!navOpen)}
            >
              <Icon name="bars" />
              <span className="grr-header__sr">Menu</span>
            </button>
          </div>
          <nav id="grr-header-nav" className={`grr-header__nav ${navOpen ? 'is-open' : ''}`}>
            <ActionLinks session={session} />
            <UserLinks session={session} />
            <div className="grr-header__group grr-header__group--meta">
              <LanguageMenu />
            </div>
          </nav>
        </div>
        {config.headerMessageHtml && (
          <Html className="grr-header__message" html={config.headerMessageHtml} />
        )}
      </div>
      <button
        type="button"
        className="grr-header__collapse"
        id="grr-header-toggle"
        aria-controls="grr-header-panel"
        aria-expanded={!collapsed}
        aria-label={toggleLabel}
        title={toggleLabel}
        onClick={toggle}
      >
        <Icon name="chevron-up" />
      </button>
    </header>
  );
}

function ActionLinks({ session }: { session: Session }) {
  const { permissions, connectedUsers } = session;
  const { t } = useI18n();
  if (!permissions.requestBooking && !permissions.administrate && session.pendingModerations + session.pendingRequests + session.pendingAccountRequests === 0) {
    return null;
  }
  return (
    <div className="grr-header__group grr-header__group--actions">
      {permissions.requestBooking && (
        <Link className="grr-header__btn" to="/contactresa">
          <Icon name="calendar-plus" />
          {t('reserver')}
        </Link>
      )}
      <TodoLinks session={session} />
      {permissions.administrate && (
        <Link className="grr-header__link" to="/admin/admin.php" reloadDocument>
          <Icon name="gear" />
          {t('admin')}
        </Link>
      )}
      {connectedUsers !== null && (
        <Link className="grr-header__link" to="/admin/admin.php?p=admin_view_connexions" reloadDocument>
          <Icon name="users" />
          {connectedUsers}
          {t(connectedUsers === 1 ? 'one_connected' : 'several_connected')}
        </Link>
      )}
    </div>
  );
}

function UserLinks({ session: { user, permissions, headerLinks } }: { session: Session }) {
  const { t } = useI18n();
  return (
    <div className="grr-header__group grr-header__group--user">
      {permissions.search && (
        <Link className="grr-header__link" to="/report">
          <Icon name="chart-column" />
          {t('report')}
        </Link>
      )}
      {headerLinks.length > 0 && (
        <span className="grr-header__custom">
          <CustomLinks links={headerLinks} />
        </span>
      )}
      {user ? (
        <>
          <ModuleContent place="header" className="grr-header__auth grr-header__auth--login" />
          <AccountMenu user={user} />
        </>
      ) : (
        <LoginLink />
      )}
    </div>
  );
}
