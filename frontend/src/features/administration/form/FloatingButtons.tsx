import { Link } from 'react-router';

import { useI18n } from '../../../shared/i18n/i18n';

/** Boutons d'un long formulaire, toujours visibles en bas à droite. */
export function FloatingButtons({ backUrl, isSaving }: { backUrl?: string; isSaving: boolean }) {
  const { t } = useI18n();
  return (
    <>
      {backUrl && (
        <Link to={backUrl} className="btn btn-default position-fixed elevation-4" style={{ bottom: 125, right: 20, zIndex: 99 }}>
          <i className="fas fa-circle-left" /> {t('back')}
        </Link>
      )}
      <button type="submit" disabled={isSaving} className="btn btn-primary position-fixed elevation-4" style={{ bottom: 70, right: 20, zIndex: 99 }}>
        <i className="fas fa-save" /> {t('save')}
      </button>
    </>
  );
}
