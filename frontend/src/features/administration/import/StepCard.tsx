import type { ReactNode } from 'react';

import { useI18n } from '../../../shared/i18n/i18n';

const STEPS = 4;

export function StepCard({ step, icon, children }: { step: number; icon: string; children: ReactNode }) {
  const { t } = useI18n();
  return (
    <div className="card">
      <div className="card-header">
        <h4 className="card-title">
          <i className={`fas fa-${icon} mr-2`} />
          {t(`admin_import_titre_etape${step}`)}
        </h4>
        <div className="card-tools">
          {t('etape_n')} {step} / {STEPS}
        </div>
      </div>
      <div className="card-body">{children}</div>
    </div>
  );
}

/** Texte traduit où une valeur ressort en gras. */
export function Emphasized({ text, param, children }: { text: string; param: string; children: ReactNode }) {
  const { t } = useI18n();
  const [before, after] = t(text).split(param);
  return (
    <>
      {before}
      <strong>{children}</strong>
      {after}
    </>
  );
}
