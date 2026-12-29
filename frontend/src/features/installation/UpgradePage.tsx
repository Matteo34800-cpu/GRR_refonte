import { Link } from 'react-router';

import { ApiError } from '../../shared/api/client';
import { createTranslate } from '../../shared/i18n/i18n';
import { DefaultStyles } from '../../shared/ui/ThemeStyles';
import { useUpgrade, useUpgradeState } from './api';

/** Mise à jour d'une base d'une ancienne version : seule page accessible tant qu'elle n'est pas faite. */
export function UpgradePage() {
  const { isNeeded, version, newVersion, locale, texts } = useUpgradeState();
  const upgrade = useUpgrade();
  const t = createTranslate(texts);

  return (
    <div lang={locale.slice(0, 2)}>
      <DefaultStyles />
      <title>GRR</title>
      <h3>{t('maj_bdd')}</h3>
      {isNeeded ? (
        <form action={() => upgrade.mutate()}>
          <p>
            <span style={{ color: 'red' }}>
              <b>
                {t('maj_bdd_not_update')} {t('maj_version_bdd')}
                {version}
              </b>
            </span>
            <br />
            {t('maj_do_update')}
            <b>{newVersion}</b>
          </p>
          {upgrade.error && (
            <p role="alert">
              <b>{upgrade.error instanceof ApiError ? t(upgrade.error.message) : upgrade.error.message}</b>
            </p>
          )}
          <input type="submit" value={t('maj_submit_update')} disabled={upgrade.isPending} />
        </form>
      ) : (
        <>
          <p>{t('maj_no_update_to_do')}</p>
          <p style={{ textAlign: 'center' }}>
            {/* Chargement complet : GRR relit tout dans la base mise à jour */}
            <Link to="/" reloadDocument>{t('welcome')}</Link>
          </p>
        </>
      )}
    </div>
  );
}
