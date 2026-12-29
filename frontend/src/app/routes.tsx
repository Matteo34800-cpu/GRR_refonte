import type { RouteObject } from 'react-router';

import { LoggedOutPage } from '../features/authentication/LoggedOutPage';
import { LoginPage } from '../features/authentication/LoginPage';
import { RequireAccess } from '../features/authentication/RequireAccess';
import { DayPlanningPage } from '../features/planning/day/DayPlanningPage';
import { HomeRedirect } from '../features/planning/HomeRedirect';
import { PlanningError } from '../features/planning/PlanningError';
import { MainLayout } from './layout/MainLayout';
import { NotPortedPage } from './NotPortedPage';

/** Les adresses sont celles de l'ancienne version : les liens et favoris existants restent valables. */
export const routes: RouteObject[] = [
  { path: 'login', element: <LoginPage /> },
  { path: 'deconnexion', element: <LoggedOutPage /> },
  ...['reinitmdp', 'creationcompte', 'contactresa', 'contact', 'page'].map((path) => ({ path, element: <NotPortedPage /> })),
  {
    element: <RequireAccess />,
    children: [
      {
        element: <MainLayout />,
        children: [
          {
            errorElement: <PlanningError />,
            children: [
              { index: true, element: <HomeRedirect /> },
              { path: 'jour', element: <DayPlanningPage /> },
            ],
          },
          { path: '*', element: <NotPortedPage /> },
        ],
      },
    ],
  },
];
