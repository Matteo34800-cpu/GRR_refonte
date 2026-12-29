import { Fragment } from 'react';

import { useI18n } from '../../../shared/i18n/i18n';
import { exampleUrl, formatName, type ImportField, type ImportFormat } from './model';

/** Précisions sur certains champs. */
const TOOLTIPS: Record<string, string> = { user_identifiant: 'admin_import_identifiant_aide' };
const EXAMPLES: Record<string, string> = { udt_horaire: 'admin_import_udt_horaire_aide' };

/** Colonnes que le fichier choisi peut contenir. */
export function FieldsCard({ format }: { format: ImportFormat }) {
  const { t } = useI18n();
  return (
    <div className="card">
      <h4 className="card-header">
        <i className="fas fa-list mr-2" />
        {t('admin_import_champs_disponibles')}
      </h4>
      <div className="card-body">
        <div className="alert alert-info mb-0">
          <div className="mb-2">
            <strong>{t('admin_import_colonnes_attendues')}</strong>
          </div>
          <ul>
            {format.fields.map((field) => (
              <FieldLine key={field.name} field={field} />
            ))}
            {format.format === 'undeuxtemps' && <li className="text-muted">{t('admin_import_udt_colonnes_ignorees')}</li>}
          </ul>
        </div>
        <blockquote className="quote-info">
          <small>
            * : {t('admin_import_note_obligatoire')}
            <br />
            <i className="fas fa-key" /> : {t('admin_import_note_unique')}
            <br />
            <sup>1</sup> : {t('admin_import_note_multiples')}
          </small>
        </blockquote>
      </div>
    </div>
  );
}

function FieldLine({ field: { name, isRequired, isUnique, isMultiple } }: { field: ImportField }) {
  const { t } = useI18n();
  return (
    <li>
      {isUnique && <i className="fas fa-key" />} {t(`admin_import_champ_${name}`)}
      {isRequired && '*'}
      {isMultiple && <sup>(1)</sup>}
      {EXAMPLES[name] && ` (${t(EXAMPLES[name])})`} {TOOLTIPS[name] && <i className="fas fa-info-circle" title={t(TOOLTIPS[name])} />}
    </li>
  );
}

export function ExamplesCard({ formats }: { formats: ImportFormat[] }) {
  const { t } = useI18n();
  return (
    <div className="card">
      <h4 className="card-header">
        <i className="fas fa-file-download mr-2" />
        {t('admin_import_exemple_csv')}
      </h4>
      <div className="card-body">
        {formats.map((format, index) => (
          <Fragment key={exampleUrl(format)}>
            {index > 0 && formats[index - 1]?.type !== format.type && <hr />}
            <a href={exampleUrl(format)} download className="btn btn-outline-info btn-block btn-flat">
              <i className="fas fa-download mr-1" />
              {t(`admin_import_type_${format.type}`)} - {formatName(format.format, t)}
            </a>
          </Fragment>
        ))}
      </div>
    </div>
  );
}
