import { useState, type ReactNode } from 'react';
import { Link } from 'react-router';

import { useAdminBody } from '../administration/useAdminBody';
import type { Installation } from './api';
import { useTexts } from './texts';

const STEPS = ['etape_prerequis', 'etape_serveur', 'etape_base', 'etape_grr', 'etape_tables', 'etape_termine'];
const DEVELOPMENT_VERSION = /a|b|RC/;

export function InstallationFrame({ installation, step, children }: { installation: Installation; step: number; children: ReactNode }) {
  const t = useTexts();
  const [isMenuToggled, setIsMenuToggled] = useState(false);
  useAdminBody(isMenuToggled);
  const { locale, locales, version } = installation;

  return (
    <div className="wrapper" lang={locale.slice(0, 2)}>
      <title>{t('titre')}</title>
      <meta name="robots" content="noindex" />
      <nav className="main-header navbar navbar-expand navbar-white navbar-light">
        <ul className="navbar-nav">
          <li className="nav-item">
            <button type="button" className="nav-link btn btn-link" title={t('etapes')} onClick={() => setIsMenuToggled(!isMenuToggled)}>
              <i className="fas fa-bars" />
            </button>
          </li>
        </ul>
        <ul className="navbar-nav ml-auto">
          <li className="nav-item">
            <span className="nav-link" title={t('langue_titre')}>
              <img src={`/legacy/images/drapeaux/${locale}_dp.png`} alt="" width="20" height="13" /> {locales.find(({ code }) => code === locale)?.name}
            </span>
          </li>
          <li className="nav-item">
            <a className="nav-link" href="https://grr.devome.com/DOC/" target="_blank" rel="noopener">
              {t('documentation')}
            </a>
          </li>
        </ul>
      </nav>
      <aside className="main-sidebar sidebar-dark-primary elevation-4">
        <Link to="/installation" className="brand-link" reloadDocument>
          <span className="brand-text font-weight-light">{t('marque')}</span>
        </Link>
        <div className="sidebar">
          <nav className="mt-2">
            <ul className="nav nav-pills nav-sidebar flex-column">
              {STEPS.map((name, number) => (
                <li key={name} className="nav-item">
                  <span className={`nav-link ${number === step ? 'active' : ''}`} aria-current={number === step ? 'step' : undefined}>
                    <i className={`nav-icon ${stepIcon(number, step)}`} />
                    <p>{number === 0 ? t(name) : `${number}. ${t(name)}`}</p>
                  </span>
                </li>
              ))}
            </ul>
          </nav>
        </div>
      </aside>
      <div className="content-wrapper">
        <div className="content-header">
          <div className="container-fluid">
            <h1 className="m-0">{t('titre')}</h1>
          </div>
        </div>
        <section className="content">
          <div className="container-fluid">
            {DEVELOPMENT_VERSION.test(version) && (
              <div className="alert alert-danger" role="alert">
                {t('alerte_version')} <a href="https://github.com/JeromeDevome/GRR/releases">{t('alerte_version_lien')}</a>
              </div>
            )}
            {children}
          </div>
        </section>
      </div>
      <footer className="main-footer">
        <strong>
          {t('pied')} - <a href="https://devome.com/">DEVOME</a> - {version}
        </strong>
      </footer>
    </div>
  );
}

function stepIcon(number: number, current: number): string {
  if (number < current) {
    return 'fas fa-check-circle text-success';
  }
  return number === current ? 'fas fa-arrow-right' : 'far fa-circle';
}
