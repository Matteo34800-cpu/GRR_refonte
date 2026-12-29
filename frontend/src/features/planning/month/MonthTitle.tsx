import { Link } from 'react-router';

import { capitalize, formatDate, type CalendarDate } from '../../../shared/date';
import { useI18n } from '../../../shared/i18n/i18n';

/** « Décembre 2026 », où l'année ouvre le planning sur plusieurs mois. */
export function MonthTitle({ month, area }: { month: CalendarDate; area: number }) {
  const { t, locale } = useI18n();
  return (
    <>
      {capitalize(formatDate(month, locale, ['month']))}{' '}
      <Link to={`/annee?area=${area}`} title={t('see_all_the_rooms_for_several_months')}>
        {formatDate(month, locale, ['year'])}
      </Link>
    </>
  );
}
