import { capitalize, dayName } from '../../../shared/date';
import { useI18n } from '../../../shared/i18n/i18n';
import type { ImportResult } from './model';
import { StepCard } from './StepCard';

interface Props {
  result: ImportResult;
  total: number;
  /** Numéro dans le fichier de la première ligne envoyée. */
  firstLine: number;
}

export function ResultStep({ result: { imported, ignored, timetable, failures }, total, firstLine }: Props) {
  const { t, locale } = useI18n();
  return (
    <StepCard step={4} icon="check">
      <div className="alert alert-success" role="status">
        {timetable
          ? t('admin_import_resultat_series', { '%series%': timetable.series, '%reservations%': timetable.bookings, '%lignes%': imported })
          : t('admin_import_resultat_importees', { '%n%': imported, '%total%': total })}
      </div>
      {timetable && timetable.deleted > 0 && <div className="alert alert-warning">{t('admin_import_resultat_supprimees', { '%n%': timetable.deleted })}</div>}
      {ignored > 0 && <div className="alert alert-warning">{t('admin_import_resultat_ignorees', { '%n%': ignored })}</div>}
      {failures.length > 0 && (
        <>
          <div className="alert alert-danger">{t(timetable ? 'admin_import_resultat_creneaux_echecs' : 'admin_import_resultat_echecs', { '%n%': failures.length })}</div>
          <ul className="text-danger">
            {failures.map(({ line, weekday, label, error, params }, index) => (
              <li key={index}>
                {line === null ? `${weekday === null ? '' : capitalize(dayName(weekday, locale, 'weekday'))} ${label}` : t('admin_import_ligne_n', { '%n%': line + firstLine })} : {t(error, params)}
              </li>
            ))}
          </ul>
        </>
      )}
    </StepCard>
  );
}
