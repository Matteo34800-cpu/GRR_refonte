import { Navigate, Outlet, useLocation } from 'react-router';

import { usePlanningAddress } from './address';

/** Sans ressource choisie, les plannings d'une ressource laissent la place à ceux du domaine. */
export function RoomRequired() {
  const { pathname, search } = useLocation();
  const { selection } = usePlanningAddress();
  return selection.has('room') ? <Outlet /> : <Navigate to={`${pathname}_all${search}`} replace />;
}
