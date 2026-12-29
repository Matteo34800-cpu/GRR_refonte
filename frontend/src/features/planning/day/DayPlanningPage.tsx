import type { ReactNode } from 'react';
import { useNavigate } from 'react-router';

import { capitalize, longDate } from '../../../shared/date';
import { useI18n } from '../../../shared/i18n/i18n';
import { Icon } from '../../../shared/ui/Dropdown';
import { dayUrl, usePlanningAddress } from '../address';
import { useDayPlanning, type DayPlanning } from '../api';
import { PlanningLayout } from '../PlanningLayout';
import { PrintButton } from '../PrintButton';
import { DayTable } from './DayTable';

const dayTypeClass = { publicHoliday: 'ferie', schoolHoliday: 'vacance' };

export function DayPlanningPage() {
  const { selection, date, isPrinted, canGoBack } = usePlanningAddress();
  const planning = useDayPlanning(selection, date);
  const target: Record<string, number> = planning.room ? { room: planning.room } : { area: planning.area.id };

  return (
    <PlanningLayout view="jour" areaView="jour" date={planning.date} room={planning.room}>
      {({ menuButton, printOpensNewWindow }) => (
        <DayTable
          planning={planning}
          isPrinted={isPrinted}
          caption={
            <>
              {!isPrinted && (
                <DayNavigation planning={planning} target={target}>
                  <PrintButton url={dayUrl('jour', planning.date, target)} newWindow={printOpensNewWindow} />
                </DayNavigation>
              )}
              <div>
                {menuButton && <div className="left">{menuButton}</div>}
                <DayTitle planning={planning} />
                {isPrinted && canGoBack && (
                  <span id="lienPrecedent">
                    <BackButton />
                  </span>
                )}
              </div>
            </>
          }
        />
      )}
    </PlanningLayout>
  );
}

function DayNavigation({ planning, target, children }: { planning: DayPlanning; target: Record<string, number>; children: ReactNode }) {
  const { t } = useI18n();
  const navigate = useNavigate();
  return (
    <div className={planning.dayType ? dayTypeClass[planning.dayType] : undefined}>
      <div className="ligne23">
        <div className="left">
          <button type="button" className="btn btn-default btn-xs" onClick={() => void navigate(dayUrl('jour', planning.previousDay, target))}>
            <Icon name="angles-left" /> {t('daybefore')}
          </button>
        </div>
        {children}
        <div className="right">
          <button type="button" className="btn btn-default btn-xs" onClick={() => void navigate(dayUrl('jour', planning.nextDay, target))}>
            {t('dayafter')} <Icon name="angles-right" />
          </button>
        </div>
      </div>
    </div>
  );
}

function DayTitle({ planning: { area, cycleDay, date } }: { planning: DayPlanning }) {
  const { t, locale } = useI18n();
  const cycle = typeof cycleDay === 'number' ? `${t('rep_type_6')} ${cycleDay}` : cycleDay;
  return (
    <h4 className="titre">
      {area.name} - {t('all_areas')} {cycle && ` - ${cycle}`}
      <br />
      {capitalize(longDate(date, locale))}
    </h4>
  );
}

function BackButton() {
  const { t } = useI18n();
  const navigate = useNavigate();
  return (
    <button type="button" className="btn btn-default btn-xs" onClick={() => void navigate(-1)}>
      {t('previous')}
    </button>
  );
}
