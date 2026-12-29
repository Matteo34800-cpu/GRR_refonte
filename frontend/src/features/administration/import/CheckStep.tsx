import { shortDate } from '../../../shared/date';
import { useI18n } from '../../../shared/i18n/i18n';
import { isValid, type CheckedRow, type ImportOptions } from './model';
import { Emphasized, StepCard } from './StepCard';

interface Props {
  options: ImportOptions;
  /** Champs lus, dans l'ordre des colonnes. */
  fields: string[];
  rows: CheckedRow[];
  needsPeriod: boolean;
  isBusy: boolean;
  onBack: () => void;
  onImport: () => void;
}

/** Montre ce qui va être créé, modifié ou ignoré, avant d'enregistrer quoi que ce soit. */
export function CheckStep({ options, fields, rows, needsPeriod, isBusy, onBack, onImport }: Props) {
  const { t } = useI18n();
  const validCount = rows.filter(isValid).length;
  return (
    <StepCard step={3} icon="check-double">
      {needsPeriod && (
        <div className="alert alert-info">
          <Emphasized text="admin_import_periode_rappel" param="%periode%">
            {shortDate(options.firstDay)} - {shortDate(options.lastDay)}
          </Emphasized>
        </div>
      )}
      <p className="text-muted">
        <Emphasized text={options.skipsFirstRow ? 'admin_import_total_hors_entete' : 'admin_import_total'} param="%n%">
          {rows.length}
        </Emphasized>{' '}
        {t('admin_import_toutes_lignes')}
      </p>
      <div className="table-responsive">
        <table className="table table-bordered table-sm">
          <thead>
            <tr>
              <th>{t('admin_import_action')}</th>
              {fields.map((name) => (
                <th key={name}>{t(`admin_import_champ_${name}`)}</th>
              ))}
            </tr>
          </thead>
          <tbody>
            {rows.map((row, index) => (
              <tr key={index}>
                <td className={isValid(row) ? (row.exists ? 'table-warning' : 'table-success') : 'table-danger'} title={isValid(row) ? undefined : t('admin_import_ligne_invalide')}>
                  {t(row.exists ? 'admin_import_modification' : 'admin_import_creation')}
                </td>
                {fields.map((name) => {
                  const problem = row.errors[name];
                  return (
                    <td key={name} className={problem && 'table-danger'} title={problem && t(problem.error, problem.params)}>
                      {row.values[name]}
                    </td>
                  );
                })}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
      <div className="d-flex justify-content-between">
        <button type="button" className="btn btn-secondary" onClick={onBack}>
          <i className="fas fa-arrow-left mr-1" />
          {t('back')}
        </button>
        <button type="button" className="btn btn-success" disabled={validCount === 0 || isBusy} onClick={onImport}>
          <i className="fas fa-database mr-1" />
          {t('admin_import_importer_valides', { '%n%': validCount, '%total%': rows.length })}
        </button>
      </div>
    </StepCard>
  );
}
