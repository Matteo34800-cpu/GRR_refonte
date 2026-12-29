import type { RouteObject } from 'react-router';

import { LoggedOutPage } from '../features/authentication/LoggedOutPage';
import { LoginPage } from '../features/authentication/LoginPage';
import { RequireAccess } from '../features/authentication/RequireAccess';
import { MainLayout } from './layout/MainLayout';
import { NotPortedPage } from './NotPortedPage';

/** Les adresses sont celles de l'ancienne version : les liens et favoris existants restent valables. */
export const routes: RouteObject[] = [
  { path: 'login', element: <LoginPage /> },
  { path: 'deconnexion', element: <LoggedOutPage /> },
  ...['reinitmdp', 'creationcompte', 'contactresa', 'contact', 'page'].map((path) => ({ path, element: <NotPortedPage /> })),
  {
    element: <RequireAccess />,
    children: [{ element: <MainLayout />, children: [{ path: '*', element: <NotPortedPage /> }] }],
  },
];
