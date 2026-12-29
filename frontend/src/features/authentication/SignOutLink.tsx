import type { ReactNode } from 'react';

import { useConfig } from '../../shared/api/config';
import { useI18n } from '../../shared/i18n/i18n';
import { openPage, signOut, useSession } from './session';

/** Lien pour se déconnecter, ou pour revenir au portail qui a connecté la personne. L'administrateur peut le cacher. */
export function SignOutLink({ className, icon }: { className?: string; icon?: ReactNode }) {
  const { t } = useI18n();
  const { authenticationRequired } = useConfig();
  const { isOffered, portalUrl } = useSession().signOut;
  if (portalUrl) {
    return (
      <a className={className} href={portalUrl}>
        {icon}
        {t('Portail_accueil')}
      </a>
    );
  }
  return (
    isOffered && (
      <a
        className={className}
        href="/deconnexion"
        onClick={(event) => {
          event.preventDefault();
          void signOut(authenticationRequired).then(openPage);
        }}
      >
        {icon}
        {t('disconnect')}
      </a>
    )
  );
}
