import { Suspense, useEffect, useState } from 'react';
import { useSearchParams } from 'react-router';

import { ApiError } from '../../shared/api/client';
import { useConfig } from '../../shared/api/config';
import { useI18n } from '../../shared/i18n/i18n';
import { NOT_FOUND, PageError, PageErrorBoundary } from '../../shared/ui/PageError';
import { ErrorMessage } from '../bookings/BookingSheet';
import './admin.css';
import { AdminNavbar } from './AdminNavbar';
import { AdminSidebar } from './AdminSidebar';
import { FieldHighlight } from './FieldHighlight';
import { useAdminMenu } from './menu';
import { ADMIN_PAGES } from './pages';
import { SubtitleSlot } from './Subtitle';
import { ToastProvider } from './toast';

const BODY_CLASSES = ['sidebar-mini', 'layout-fixed'];
/** En dessous, le menu recouvre la page au lieu de la décaler. */
const NARROW_SCREEN = 992;
const DEFAULT_PAGE = 'admin_accueil';

/** Cadre de l'administration : bandeau, menu et page demandée par « ?p= ». */
export function AdminLayout() {
  const { t } = useI18n();
  const { company } = useConfig();
  const [query] = useSearchParams();
  const { version, pages } = useAdminMenu();
  const [isMenuToggled, setIsMenuToggled] = useState(false);
  const [subtitleSlot, setSubtitleSlot] = useState<HTMLElement | null>(null);
  const name = query.get('p') ?? DEFAULT_PAGE;
  const page = ADMIN_PAGES[name];
  const menuPage = page?.menuPage ?? name;

  useEffect(() => {
    document.body.classList.add(...BODY_CLASSES);
    return () => document.body.classList.remove(...BODY_CLASSES);
  }, []);
  useEffect(() => {
    const isNarrow = window.innerWidth < NARROW_SCREEN;
    document.body.classList.toggle('sidebar-collapse', isNarrow !== isMenuToggled);
    document.body.classList.toggle('sidebar-open', isNarrow && isMenuToggled);
  }, [isMenuToggled]);

  return (
    <ToastProvider>
      <title>{`GRR Admin - ${company}`}</title>
      <div className="wrapper">
        <AdminNavbar onToggleMenu={() => setIsMenuToggled(!isMenuToggled)} />
        <AdminSidebar currentPage={menuPage} />
        <div className="content-wrapper">
          <div className="content-header">
            <div className="container-fluid">
              <div className="row mb-2">
                <div className="col col-sm-12">
                  <h1 className="m-0">
                    {t(page?.title ?? name)}
                    {page?.subtitle && <small> - {t(page.subtitle)}</small>}
                    <small ref={setSubtitleSlot} />
                  </h1>
                </div>
              </div>
            </div>
          </div>
          <section className="content">
            <div className="container-fluid h-100">
              {pages.includes(page?.hasOwnRight ? name : menuPage) ? (
                // Une page n'hérite jamais de l'état de la précédente
                <SubtitleSlot value={subtitleSlot}>
                  <PageErrorBoundary key={query.toString()}>
                    <Suspense fallback={null}>
                      <FieldHighlight />
                      {page?.element ?? <PageError error={new ApiError(404, NOT_FOUND)} />}
                    </Suspense>
                  </PageErrorBoundary>
                </SubtitleSlot>
              ) : (
                <ErrorMessage error={new ApiError(403, 'norights')} />
              )}
            </div>
          </section>
        </div>
        <footer className="main-footer">
          <strong>
            GRR : {t('admin_layout_grr_nom')} - <a href="https://devome.com/">DEVOME</a> - <b>{t('grr_version')}</b> {version}
          </strong>
        </footer>
      </div>
    </ToastProvider>
  );
}
