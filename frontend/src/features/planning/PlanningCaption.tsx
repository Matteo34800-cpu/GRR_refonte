import type { ReactNode } from 'react';
import { useNavigate } from 'react-router';

import { useI18n } from '../../shared/i18n/i18n';
import { Icon } from '../../shared/ui/Dropdown';
import { usePlanningAddress } from './address';
import type { PlannedDay } from './api';
import { PrintButton } from './PrintButton';

export interface PlanningControls {
  menuButton: ReactNode;
  printOpensNewWindow: boolean;
}

interface Props {
  controls: PlanningControls;
  /** Adresse de ce planning, pour sa version à imprimer. */
  url: string;
  previous: { label: string; url: string };
  next: { label: string; url: string };
  title: ReactNode;
  dayType?: PlannedDay['dayType'];
  children?: ReactNode;
}

/** En-tête commun aux plannings : période précédente et suivante, impression, menu et titre. */
export function PlanningCaption({ controls, url, previous, next, title, dayType = null, children }: Props) {
  const { t } = useI18n();
  const navigate = useNavigate();
  const { isPrinted, canGoBack } = usePlanningAddress();
  return (
    <>
      {!isPrinted && (
        <div className={dayTypeClass(dayType)}>
          <div className="ligne23">
            <div className="left">
              <button type="button" className="btn btn-default btn-xs" onClick={() => void navigate(previous.url)}>
                <Icon name="angles-left" /> {t(previous.label)}
              </button>
            </div>
            <PrintButton url={url} newWindow={controls.printOpensNewWindow} />
            <div className="right">
              <button type="button" className="btn btn-default btn-xs" onClick={() => void navigate(next.url)}>
                {t(next.label)} <Icon name="angles-right" />
              </button>
            </div>
          </div>
        </div>
      )}
      <div>
        {controls.menuButton && <div className="left">{controls.menuButton}</div>}
        <h4 className="titre">{title}</h4>
        {isPrinted && canGoBack && (
          <span id="lienPrecedent">
            <button type="button" className="btn btn-default btn-xs" onClick={() => void navigate(-1)}>
              {t('previous')}
            </button>
          </span>
        )}
        {!isPrinted && children}
      </div>
    </>
  );
}

export function dayTypeClass(dayType: PlannedDay['dayType']): string {
  return dayType === null ? '' : { publicHoliday: 'ferie', schoolHoliday: 'vacance' }[dayType];
}

/** « Jours Cycle 3 », ou le nom donné à ce jour. */
export function useCycleDayLabel(): (cycleDay: string | null) => string | null {
  const { t } = useI18n();
  return (cycleDay) => (cycleDay !== null && /^\d+$/.test(cycleDay) ? `${t('rep_type_6')} ${cycleDay}` : cycleDay);
}
