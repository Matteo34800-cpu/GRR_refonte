import type { FormEvent } from 'react';

import { useI18n } from '../../../shared/i18n/i18n';
import { Select } from '../form/fields';
import { useToasts } from '../toast';
import type { CsvContent, ImportFormat, ImportOptions } from './model';
import { Emphasized, StepCard } from './StepCard';

const PREVIEW_ROWS = 10;

interface Props {
  options: ImportOptions;
  format: ImportFormat;
  content: CsvContent;
  /** Champ de chaque colonne, vide pour l'ignorer. */
  columns: string[];
  isBusy: boolean;
  onChange: (columns: string[]) => void;
  onBack: () => void;
  onContinue: () => void;
}

/** Fait correspondre chaque colonne du fichier à un champ de GRR. */
export function ColumnsStep({ options, format, content, columns, isBusy, onChange, onBack, onContinue }: Props) {
  const { t } = useI18n();
  const toasts = useToasts();
  const fieldName = (name: string) => t(`admin_import_champ_${name}`);

  function submit(event: FormEvent) {
    event.preventDefault();
    const missing = format.fields.filter(({ name, isRequired }) => isRequired && !columns.includes(name));
    if (missing.length > 0) {
      toasts.show('error', `${t('admin_import_note_obligatoire')} : ${missing.map(({ name }) => fieldName(name)).join(', ')}`);
    } else {
      onContinue();
    }
  }

  // Un champ ne se lit que dans une colonne : la choisir ailleurs libère la première
  const assign = (column: number, name: string) => onChange(columns.map((other, index) => (index === column ? name : other === name ? '' : other)));

  return (
    <StepCard step={2} icon="table">
      <p className="text-muted">
        {t('admin_import_separateur')} : <strong>{options.separator}</strong> - {t('admin_import_separateur_multiples')} : <strong>{options.multipleSeparator}</strong>
      </p>
      <p className="text-muted">
        <Emphasized text="admin_import_fichier_apercu" param="%fichier%">
          {content.fileName}
        </Emphasized>
      </p>
      <form onSubmit={submit}>
        <div className="table-responsive">
          <table className="table table-bordered table-sm">
            <thead>
              <tr>
                {columns.map((name, column) => (
                  <th key={column} className="align-top">
                    <label htmlFor={`mapping-${column}`}>{t('admin_import_colonne', { '%n%': column + 1 })}</label>
                    <Select
                      id={`mapping-${column}`}
                      className="form-control form-control-sm"
                      value={name}
                      onChange={(chosen) => assign(column, chosen)}
                      choices={[['', t('admin_import_ignorer_colonne')], ...format.fields.map((field) => [field.name, fieldName(field.name)] as const)]}
                    />
                  </th>
                ))}
              </tr>
            </thead>
            <tbody>
              {content.rows.slice(0, PREVIEW_ROWS).map((row, index) => (
                <tr key={index} className={index === 0 && options.skipsFirstRow ? 'table-secondary' : ''}>
                  {columns.map((_, column) => (
                    <td key={column}>{row[column]}</td>
                  ))}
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
          <button type="submit" className="btn btn-primary" disabled={isBusy}>
            <i className="fas fa-arrow-right mr-1" />
            {t('admin_import_continuer')}
          </button>
        </div>
      </form>
    </StepCard>
  );
}
