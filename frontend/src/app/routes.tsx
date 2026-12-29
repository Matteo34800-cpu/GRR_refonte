import { Navigate, type RouteObject } from 'react-router';

import { AccountPage } from '../features/account/AccountPage';
import { AccountRequestPage } from '../features/account/AccountRequestPage';
import { PasswordResetPage } from '../features/account/PasswordResetPage';
import { LoggedOutPage } from '../features/authentication/LoggedOutPage';
import { LoginPage } from '../features/authentication/LoginPage';
import { RequireAccess } from '../features/authentication/RequireAccess';
import { TwoFactorPage } from '../features/authentication/TwoFactorPage';
import { BookingRequestPage } from '../features/booking-requests/BookingRequestPage';
import { BookingHistoryPage } from '../features/bookings/BookingHistoryPage';
import { BookingSheetPage } from '../features/bookings/BookingSheetPage';
import { ConfirmationLetterPage } from '../features/bookings/ConfirmationLetterPage';
import { BookingFormPage } from '../features/bookings/editing/BookingFormPage';
import { ExchangePage } from '../features/bookings/exchange/ExchangePage';
import { ModerationPage } from '../features/bookings/moderation/ModerationPage';
import { ContactPage } from '../features/contact/ContactPage';
import { ContentPage } from '../features/content/ContentPage';
import { UnsubscribePage } from '../features/mail/UnsubscribePage';
import { DayPlanningPage } from '../features/planning/day/DayPlanningPage';
import { HomeRedirect } from '../features/planning/HomeRedirect';
import { CompactMonthPage } from '../features/planning/month/CompactMonthPage';
import { MonthPage } from '../features/planning/month/MonthPage';
import { PlanningError } from '../features/planning/PlanningError';
import { RoomRequired } from '../features/planning/RoomRequired';
import { AreaWeekPage } from '../features/planning/week/AreaWeekPage';
import { RoomWeekPage } from '../features/planning/week/RoomWeekPage';
import { YearPage } from '../features/planning/year/YearPage';
import { ReportPage } from '../features/report/ReportPage';
import { AreaAccessPage, RoomAccessPage } from '../features/rooms/AccessPages';
import { RoomSheetPage } from '../features/rooms/RoomSheetPage';
import { ApiError } from '../shared/api/client';
import { NOT_FOUND, PageError, RouteError } from '../shared/ui/PageError';
import { MainLayout } from './layout/MainLayout';

/** Les adresses sont celles de l'ancienne version : les liens et favoris existants restent valables. */
export const routes: RouteObject[] = [
  ...['index.php', 'app.php'].map((path) => ({ path, element: <Navigate to="/" replace /> })),
  {
    errorElement: <RouteError />,
    children: [
      { path: 'login', element: <LoginPage /> },
      { path: 'deconnexion', element: <LoggedOutPage /> },
      { path: 'contact', element: <ContactPage /> },
      {
        element: <MainLayout />,
        children: [
          {
            errorElement: <RouteError />,
            children: [
              { path: 'contactresa', element: <BookingRequestPage /> },
              { path: 'page', element: <ContentPage /> },
              { path: 'doubleauth', element: <TwoFactorPage /> },
              { path: 'reinitmdp', element: <PasswordResetPage /> },
              { path: 'creationcompte', element: <AccountRequestPage /> },
              { path: 'desinscription', element: <UnsubscribePage /> },
            ],
          },
        ],
      },
      {
        element: <RequireAccess />,
        children: [
          { path: 'pdfgenerator', element: <ConfirmationLetterPage /> },
          { path: 'admin', element: <Navigate to="/admin/admin.php" replace /> },
          // Chargée à part : la plupart des visiteurs n'y vont jamais
          { path: 'admin/admin.php', lazy: async () => ({ Component: (await import('../features/administration/AdminLayout')).AdminLayout }) },
          { path: 'ressourcefiche', element: <RoomSheetPage /> },
          { path: 'vuedroitsressource', element: <RoomAccessPage /> },
          { path: 'vuedroitsdomaine', element: <AreaAccessPage /> },
          {
            element: <MainLayout />,
            children: [
              {
                errorElement: <PlanningError />,
                children: [
                  { index: true, element: <HomeRedirect /> },
                  { path: 'jour', element: <DayPlanningPage /> },
                  { element: <RoomRequired />, children: [{ path: 'semaine', element: <RoomWeekPage /> }, { path: 'mois', element: <MonthPage view="mois" /> }] },
                  { path: 'semaine_all', element: <AreaWeekPage /> },
                  { path: 'mois_all', element: <MonthPage view="mois_all" /> },
                  { path: 'mois2_all', element: <CompactMonthPage /> },
                  { path: 'annee', element: <YearPage view="annee" /> },
                  { path: 'annee_all', element: <YearPage view="annee_all" /> },
                ],
              },
              {
                errorElement: <RouteError />,
                children: [
                  { path: 'vuereservation', element: <BookingSheetPage /> },
                  { path: 'editentree', element: <BookingFormPage /> },
                  { path: 'echangeresa', element: <ExchangePage /> },
                  { path: 'moderationsliste', element: <ModerationPage /> },
                  { path: 'account', element: <AccountPage /> },
                  { path: 'report', element: <ReportPage /> },
                  { path: 'resahistorique', element: <BookingHistoryPage /> },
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
