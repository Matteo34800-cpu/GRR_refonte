import type { ReactNode } from 'react';
import { Navigate, type RouteObject } from 'react-router';

import { RequireAccess } from '../features/authentication/RequireAccess';
import { HomeRedirect } from '../features/planning/HomeRedirect';
import { PlanningError } from '../features/planning/PlanningError';
import { RoomRequired } from '../features/planning/RoomRequired';
import { ApiError } from '../shared/api/client';
import { NOT_FOUND, PageError, RouteError } from '../shared/ui/PageError';
import { MainLayout } from './layout/MainLayout';

/** Page dont le code n'est chargé qu'au moment de l'ouvrir. */
const page = <Module,>(path: string, load: () => Promise<Module>, render: (module: Module) => ReactNode): RouteObject => ({
  path,
  lazy: async () => ({ element: render(await load()) }),
});

/** Les adresses sont celles de l'ancienne version : les liens et favoris existants restent valables. */
export const routes: RouteObject[] = [
  ...['index.php', 'app.php'].map((path) => ({ path, element: <Navigate to="/" replace /> })),
  {
    errorElement: <RouteError />,
    children: [
      page('login', () => import('../features/authentication/LoginPage'), ({ LoginPage }) => <LoginPage />),
      page('deconnexion', () => import('../features/authentication/LoggedOutPage'), ({ LoggedOutPage }) => <LoggedOutPage />),
      page('contact', () => import('../features/contact/ContactPage'), ({ ContactPage }) => <ContactPage />),
      {
        element: <MainLayout />,
        children: [
          {
            errorElement: <RouteError />,
            children: [
              page('contactresa', () => import('../features/booking-requests/BookingRequestPage'), ({ BookingRequestPage }) => <BookingRequestPage />),
              page('page', () => import('../features/content/ContentPage'), ({ ContentPage }) => <ContentPage />),
              page('doubleauth', () => import('../features/authentication/TwoFactorPage'), ({ TwoFactorPage }) => <TwoFactorPage />),
              page('reinitmdp', () => import('../features/account/PasswordResetPage'), ({ PasswordResetPage }) => <PasswordResetPage />),
              page('creationcompte', () => import('../features/account/AccountRequestPage'), ({ AccountRequestPage }) => <AccountRequestPage />),
              page('desinscription', () => import('../features/mail/UnsubscribePage'), ({ UnsubscribePage }) => <UnsubscribePage />),
            ],
          },
        ],
      },
      {
        element: <RequireAccess />,
        children: [
          page('pdfgenerator', () => import('../features/bookings/ConfirmationLetterPage'), ({ ConfirmationLetterPage }) => <ConfirmationLetterPage />),
          { path: 'admin', element: <Navigate to="/admin/admin.php" replace /> },
          page('admin/admin.php', () => import('../features/administration/AdminLayout'), ({ AdminLayout }) => <AdminLayout />),
          page('ressourcefiche', () => import('../features/rooms/RoomSheetPage'), ({ RoomSheetPage }) => <RoomSheetPage />),
          page('vuedroitsressource', () => import('../features/rooms/AccessPages'), ({ RoomAccessPage }) => <RoomAccessPage />),
          page('vuedroitsdomaine', () => import('../features/rooms/AccessPages'), ({ AreaAccessPage }) => <AreaAccessPage />),
          {
            element: <MainLayout />,
            children: [
              {
                errorElement: <PlanningError />,
                children: [
                  { index: true, element: <HomeRedirect /> },
                  page('jour', () => import('../features/planning/day/DayPlanningPage'), ({ DayPlanningPage }) => <DayPlanningPage />),
                  {
                    element: <RoomRequired />,
                    children: [
                      page('semaine', () => import('../features/planning/week/RoomWeekPage'), ({ RoomWeekPage }) => <RoomWeekPage />),
                      page('mois', () => import('../features/planning/month/MonthPage'), ({ MonthPage }) => <MonthPage view="mois" />),
                    ],
                  },
                  page('semaine_all', () => import('../features/planning/week/AreaWeekPage'), ({ AreaWeekPage }) => <AreaWeekPage />),
                  page('mois_all', () => import('../features/planning/month/MonthPage'), ({ MonthPage }) => <MonthPage view="mois_all" />),
                  page('mois2_all', () => import('../features/planning/month/CompactMonthPage'), ({ CompactMonthPage }) => <CompactMonthPage />),
                  page('annee', () => import('../features/planning/year/YearPage'), ({ YearPage }) => <YearPage view="annee" />),
                  page('annee_all', () => import('../features/planning/year/YearPage'), ({ YearPage }) => <YearPage view="annee_all" />),
                ],
              },
              {
                errorElement: <RouteError />,
                children: [
                  page('vuereservation', () => import('../features/bookings/BookingSheetPage'), ({ BookingSheetPage }) => <BookingSheetPage />),
                  page('editentree', () => import('../features/bookings/editing/BookingFormPage'), ({ BookingFormPage }) => <BookingFormPage />),
                  page('echangeresa', () => import('../features/bookings/exchange/ExchangePage'), ({ ExchangePage }) => <ExchangePage />),
                  page('moderationsliste', () => import('../features/bookings/moderation/ModerationPage'), ({ ModerationPage }) => <ModerationPage />),
                  page('account', () => import('../features/account/AccountPage'), ({ AccountPage }) => <AccountPage />),
                  page('report', () => import('../features/report/ReportPage'), ({ ReportPage }) => <ReportPage />),
                  page('resahistorique', () => import('../features/bookings/BookingHistoryPage'), ({ BookingHistoryPage }) => <BookingHistoryPage />),
                  { path: '*', element: <PageError error={new ApiError(404, NOT_FOUND)} /> },
                ],
              },
            ],
          },
        ],
      },
    ],
  },
];
