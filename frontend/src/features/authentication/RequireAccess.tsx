import { useEffect } from 'react';
import { Outlet, useLocation } from 'react-router';

import { useConfig } from '../../shared/api/config';
import { openPage, useCurrentUser } from './session';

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

  return refused ? null : <Outlet />;
}
