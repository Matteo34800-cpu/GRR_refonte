import { useEffect } from 'react';
import { Navigate, Outlet, useLocation } from 'react-router';

import { useConfig } from '../../shared/api/config';
import { isAdministration } from '../../app/ThemeStyles';
import { openPage, useCurrentUser } from './session';

/** Un mot de passe trop faible, puis un nom manquant, se règlent avant tout le reste. */
const PASSWORD_PAGE = '/account?pc=changemdp';
const PROFILE_PAGE = '/account?pc=moncompte';

/** Renvoie vers la connexion quand elle est obligatoire. L'API applique la même règle de son côté. */
export function RequireAccess() {
  const user = useCurrentUser();
  const { authenticationRequired } = useConfig();
  const { pathname, search } = useLocation();
  const requested = pathname + search;
  const refused = !user && authenticationRequired;
  const mandatoryPage = (user?.mustChangePassword && PASSWORD_PAGE) || (user?.mustCompleteName && pathname !== '/account' && PROFILE_PAGE) || null;
  const mustLeave = mandatoryPage !== null && requested !== mandatoryPage;

  useEffect(() => {
    if (refused) {
      openPage(requested === '/' ? '/login' : `/login?url=${encodeURIComponent(requested)}`);
    } else if (mustLeave && isAdministration(pathname)) {
      openPage(mandatoryPage);
    }
  }, [refused, requested, mustLeave, mandatoryPage, pathname]);

  if (mustLeave) {
    return isAdministration(pathname) ? null : <Navigate to={mandatoryPage} replace />;
  }
  return refused ? null : <Outlet />;
}
