import { useEffect } from 'react';
import { Navigate, Outlet, useLocation } from 'react-router';

import { useConfig } from '../../shared/api/config';
import { openPage, useCurrentUser } from './session';

const PASSWORD_PAGE = '/account?pc=changemdp';

/** Renvoie vers la connexion quand elle est obligatoire. L'API applique la même règle de son côté. */
export function RequireAccess() {
  const user = useCurrentUser();
  const { authenticationRequired } = useConfig();
  const { pathname, search } = useLocation();
  const requested = pathname + search;
  const refused = !user && authenticationRequired;

  useEffect(() => {
    if (refused) {
      openPage(requested === '/' ? '/login' : `/login?url=${encodeURIComponent(requested)}`);
    }
  }, [refused, requested]);

  // Un mot de passe trop faible, puis un nom manquant, se règlent avant tout le reste
  if (user?.mustChangePassword && requested !== PASSWORD_PAGE) {
    return <Navigate to={PASSWORD_PAGE} replace />;
  }
  if (user?.mustCompleteName && !user.mustChangePassword && pathname !== '/account') {
    return <Navigate to="/account?pc=moncompte" replace />;
  }
  return refused ? null : <Outlet />;
}
