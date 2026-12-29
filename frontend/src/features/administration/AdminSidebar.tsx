import { useState } from 'react';
import { Link } from 'react-router';

import { useConfig } from '../../shared/api/config';
import { useI18n } from '../../shared/i18n/i18n';
import { adminUrl, TOP_ENTRIES, useAdminMenu, visibleSections, type MenuSection } from './menu';

export function AdminSidebar({ currentPage }: { currentPage: string }) {
  const { t } = useI18n();
  const { company } = useConfig();
  const { pages, pendingAccountRequests } = useAdminMenu();
  const counters: Record<string, number> = { admin_user_demandes: pendingAccountRequests };
  return (
    <aside className="main-sidebar sidebar-dark-primary elevation-4">
      <Link to={adminUrl('admin_accueil')} className="brand-link">
        <span className="brand-text font-weight-light">GRR - {t('admin')}</span>
        <br />
        <h6 className="text-muted">{company}</h6>
      </Link>
      <section className="sidebar">
        <nav className="mt-2">
          <ul className="nav nav-pills nav-sidebar flex-column">
            {TOP_ENTRIES.filter(({ page }) => pages.includes(page)).map(({ page, label, icon }) => (
              <li key={page} className="nav-item">
                <Link to={adminUrl(page)} className={`nav-link ${page === currentPage ? 'active' : ''}`}>
                  <i className={icon} /> <p>{t(label)}</p>
                </Link>
              </li>
            ))}
            {visibleSections(pages).map((section) => (
              // Ouvrir une page déplie sa section ; en quitter une la referme
              <SidebarSection key={`${section.label}-${contains(section, currentPage)}`} section={section} currentPage={currentPage} counters={counters} />
            ))}
          </ul>
        </nav>
      </section>
    </aside>
  );
}

const contains = ({ groups }: MenuSection, page: string) => groups.flat().some((entry) => entry.page === page);

function SidebarSection({ section, currentPage, counters }: { section: MenuSection; currentPage: string; counters: Record<string, number> }) {
  const { t } = useI18n();
  const isCurrent = contains(section, currentPage);
  const [isOpen, setIsOpen] = useState(isCurrent);
  const total = section.groups.flat().reduce((sum, { page }) => sum + (counters[page] ?? 0), 0);
  return (
    <li className={`nav-item ${isOpen ? 'menu-open' : ''}`}>
      <button type="button" className={`nav-link ${isCurrent ? 'active' : ''}`} aria-expanded={isOpen} onClick={() => setIsOpen(!isOpen)}>
        <i className={section.icon} />{' '}
        <p>
          {t(section.label)}
          {total > 0 && <span className="badge badge-warning ml-1">{total}</span>}
        </p>{' '}
        <i className="fa fa-angle-left" />
      </button>
      <ul className="nav nav-treeview">
        {section.groups.map((group, index) => [
          index > 0 && (
            <li key={index} className="nav-item" role="separator">
              <hr className="my-1 mx-3" style={{ borderTopColor: 'rgba(255,255,255,.15)' }} />
            </li>
          ),
          ...group.map(({ page, label }) => (
            <li key={page} className="nav-item">
              <Link to={adminUrl(page)} className={`nav-link ${page === currentPage ? 'active' : ''}`}>
                <i className="far fa-circle nav-icon" />{' '}
                <p>
                  {t(label)}
                  {(counters[page] ?? 0) > 0 && <span className="badge badge-warning right">{counters[page]}</span>}
                </p>
              </Link>
            </li>
          )),
        ])}
      </ul>
    </li>
  );
}
