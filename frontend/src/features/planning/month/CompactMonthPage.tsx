import { Link } from 'react-router';

import { useI18n } from '../../../shared/i18n/i18n';
import { Icon } from '../../../shared/ui/Dropdown';
import { dayUrl, usePlanningAddress } from '../address';
import { usePlanning } from '../api';
import { PlanningCaption } from '../PlanningCaption';
import { PlanningLayout } from '../PlanningLayout';
import { MonthGrid } from './MonthGrid';
import { MonthTitle } from './MonthTitle';

/** Mois de toutes les ressources d'un domaine, en tableau. */
export function CompactMonthPage() {
  const { t } = useI18n();
  const { selection, date: requestedDate, isPrinted } = usePlanningAddress();
  const planning = usePlanning('month', selection, requestedDate, true);
  const { area, date, firstDay } = planning;
  const urlOf = (day: string) => dayUrl('mois2_all', day, { area: area.id });

  return (
    <PlanningLayout view="mois2_all" date={date} room={null}>
      {(controls) => (
        <MonthGrid
          list={planning}
          month={firstDay}
          page="mois2_all"
          canBook={!isPrinted}
          repeatsDays
          caption={
            <PlanningCaption
              controls={controls}
              url={urlOf(date)}
              previous={{ label: 'monthbefore', url: urlOf(planning.previous) }}
              next={{ label: 'monthafter', url: urlOf(planning.next) }}
              title={
                <>
                  {area.name} - {t('all_areas')}
                  <br />
                  <MonthTitle month={firstDay} area={area.id} />{' '}
                  {!isPrinted && (
                    <Link to={dayUrl('mois_all', date, { area: area.id })} title={t('default_room_month_all_bis')}>
                      <Icon name="arrows-rotate" />
                    </Link>
                  )}
                </>
              }
            />
          }
        />
      )}
    </PlanningLayout>
  );
}
