import { useNavigate, useSearchParams } from 'react-router';

import { useI18n } from '../../shared/i18n/i18n';
import { ErrorMessage } from '../../shared/ui/ErrorMessage';
import { criteriaOf, readAddress, writeAddress } from './address';
import { useReport, useReportForm, type ReportForm } from './api';
import { CriteriaForm } from './CriteriaForm';
import { useFieldNames } from './fieldNames';
import { EntriesTable, SummaryTable } from './ReportTables';

/** « Recherche & Stats » : les critères sont dans l'adresse. */
export function ReportPage() {
  const { t } = useI18n();
  const { data: form, error } = useReportForm();
  return (
    <div id="page-resa" className="col col-lg-12 col-md-12 col-xs-12">
      <h1 className="center">{t('search_report_stats')}</h1>
      {error && <ErrorMessage error={error} />}
      {form && <Search form={form} />}
    </div>
  );
}

function Search({ form }: { form: ReportForm }) {
  const navigate = useNavigate();
  const [query] = useSearchParams();
  const choices = readAddress(query, form);
  const { data: report, error } = useReport(query.has('is_posted') ? criteriaOf(choices) : null);
  const { t } = useI18n();
  const { nameOf } = useFieldNames(form);
  return (
    <>
      <CriteriaForm key={query.toString()} form={form} initial={choices} onSearch={(chosen) => navigate(writeAddress(chosen))} />
      {error && <ErrorMessage error={error} />}
      {report && (
        <div className="col col-xs-12">
          <hr />
          <p>
            <b>{report.count === 0 ? t('nothing_found') : `${report.count} ${t(report.count === 1 ? 'entry_found' : 'entries_found')}`}</b>
          </p>
          {report.entries.length > 0 && <EntriesTable entries={report.entries} form={form} />}
          {report.summaries.map((summary) => (
            <SummaryTable key={String(summary.countsPeriods)} summary={summary} lineTitle={nameOf(choices.groupBy)} />
          ))}
        </div>
      )}
    </>
  );
}
