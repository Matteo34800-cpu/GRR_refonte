import type { ReactNode } from 'react';
import { Link } from 'react-router';

import { useI18n } from '../../../shared/i18n/i18n';

/** Cadre commun aux trois pages des jours de cycle. */
export function CycleLayout({ tab, footer, children }: { tab: 1 | 2 | 3; footer?: ReactNode; children: ReactNode }) {
  const { t } = useI18n();
  return (
    <div className="card card-primary card-outline">
      <div className="card-header">
        <ul className="nav nav-pills card-header-pills">
          {[1, 2, 3].map((number) => (
            <li key={number} className="nav-item">
              <Link className={`nav-link ${number === tab ? 'active' : ''}`} to={`?p=admin_calend_jour_cycle${number}`}>
                {t(`admin_config_calend${number}`)}
              </Link>
            </li>
          ))}
        </ul>
      </div>
      <div className="card-body">{children}</div>
      {footer && <div className="card-footer">{footer}</div>}
    </div>
  );
}
