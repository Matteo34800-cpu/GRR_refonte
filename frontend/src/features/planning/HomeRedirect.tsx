import { Navigate } from 'react-router';

import { useHomeView } from './api';

/** L'accueil ouvre le planning choisi par la personne, ou à défaut par l'administrateur. */
export function HomeRedirect() {
  const { view, room, area, site } = useHomeView();
  const target = Object.entries({ room, area, id_site: site }).find(([, id]) => id !== null);
  return <Navigate to={target ? `/${view}?${target[0]}=${target[1]}` : `/${view}`} replace />;
}
