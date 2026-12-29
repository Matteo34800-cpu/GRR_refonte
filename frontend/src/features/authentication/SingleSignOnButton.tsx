import { useSearchParams } from 'react-router';

import { useConfig } from '../../shared/api/config';
import { useI18n } from '../../shared/i18n/i18n';
import { singleSignOnUrl } from './singleSignOn';

/** Bouton de la connexion unique, si l'administrateur en a choisi une. */
export function SingleSignOnButton() {
  const { t } = useI18n();
  const { singleSignOn } = useConfig();
  const [query] = useSearchParams();
  return (
    singleSignOn && (
      <a className="btn btn-primary" href={singleSignOnUrl(query.get('url'))} style={{ fontVariant: 'small-caps', width: '100%' }}>
        <i className="fa-solid fa-address-card" /> {t(singleSignOn.label)}
      </a>
    )
  );
}
