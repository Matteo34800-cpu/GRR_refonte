import type { ReactNode } from 'react';
import { Link, useSearchParams } from 'react-router';

import { useI18n } from '../../shared/i18n/i18n';
import { useCurrentUser, useSession } from '../authentication/session';
import './account.css';
import { AccountTwoFactorPage } from './AccountTwoFactorPage';
import { ConnectionsPage } from './ConnectionsPage';
import { OwnBookingsPage } from './OwnBookingsPage';
import { PasswordPage } from './PasswordPage';
import { ProfilePage } from './ProfilePage';

const pages: Record<string, ReactNode> = {
  moncompte: <ProfilePage />,
  changemdp: <PasswordPage />,
  doubleauth: <AccountTwoFactorPage />,
  mesconnexions: <ConnectionsPage />,
  mesreservations: <OwnBookingsPage />,
};

/** Pages du compte, avec leur menu à gauche. */
export function AccountPage() {
  const user = useCurrentUser();
  const [query] = useSearchParams();
  const { permissions } = useSession();
  const { t } = useI18n();
  if (!user) {
    return (
      <div className="alert alert-danger" role="alert">
        {t('norights')}
      </div>
    );
  }
  return (
    <>
      <nav id="menu-compte" className="col col-lg-2 col-md-2 col-xs-12">
        <MenuLink page="moncompte">Mon compte</MenuLink>
        {permissions.twoFactor && <MenuLink page="doubleauth">{t('double_auth_titre')}</MenuLink>}
        {permissions.myConnections && <MenuLink page="mesconnexions">Mes connexions</MenuLink>}
        {permissions.myBookings && <MenuLink page="mesreservations">Mes réservations</MenuLink>}
        <br />
        <br />
        <Link to="/" className="btn btn-info col-lg-12">
          Retour au planning
        </Link>
      </nav>
      <div id="page-compte" className="col col-lg-10 col-md-10 col-xs-12">
        {pages[query.get('pc') ?? 'moncompte'] ?? pages.moncompte}
      </div>
    </>
  );
}

function MenuLink({ page, children }: { page: string; children: ReactNode }) {
  return (
    <>
      <br />
      <br />
      <Link to={`/account?pc=${page}`} className="btn btn-primary col-lg-12">
        {children}
      </Link>
    </>
  );
}
