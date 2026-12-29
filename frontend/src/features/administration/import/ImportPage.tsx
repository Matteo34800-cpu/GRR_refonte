import { useMutation, useQueryClient, useSuspenseQuery } from '@tanstack/react-query';
import { useState } from 'react';

import { api } from '../../../shared/api/client';
import { today, type CalendarDate } from '../../../shared/date';
import { useForm } from '../form/useForm';
import { useToasts } from '../toast';
import { CheckStep } from './CheckStep';
import { ColumnsStep } from './ColumnsStep';
import { FileStep } from './FileStep';
import { ExamplesCard, FieldsCard } from './HelpCards';
import type { CheckedRow, CsvContent, ImportFormat, ImportOptions, ImportResult } from './model';
import { ResultStep } from './ResultStep';

const DEFAULT_TYPE = 'utilisateurs';

/** Importe un fichier CSV en quatre étapes. Rien n'est enregistré avant la dernière. */
export function ImportPage() {
  const toasts = useToasts();
  const queryClient = useQueryClient();
  const { data } = useSuspenseQuery({ queryKey: ['admin', 'import'], queryFn: () => api.get<{ formats: ImportFormat[]; lastDay: CalendarDate }>('/admin/import') });
  const formats = [...data.formats].sort((a, b) => a.type.localeCompare(b.type));
  const form = useForm<ImportOptions>({ type: DEFAULT_TYPE, format: 'grr_standard', separator: ';', multipleSeparator: ',', skipsFirstRow: false, firstDay: today(), lastDay: data.lastDay });
  const options = form.values;
  const format = formats.find(({ type, format }) => type === options.type && format === options.format) as ImportFormat;
  const [content, setContent] = useState<CsvContent | null>(null);
  const [columns, setColumns] = useState<string[]>([]);

  const body = { ...options, columns, rows: content?.rows.slice(options.skipsFirstRow ? 1 : 0) ?? [] };
  const check = useMutation({ mutationFn: () => api.post<{ rows: CheckedRow[] }>('/admin/import/check', body), onError: toasts.failed });
  const run = useMutation({ mutationFn: () => api.post<ImportResult>('/admin/import', body), onSuccess: () => queryClient.invalidateQueries(), onError: toasts.failed });

  function restart() {
    setContent(null);
    check.reset();
  }

  return (
    <div className="row">
      <div className="col-md-8">
        {run.data ? (
          <ResultStep result={run.data} total={body.rows.length} firstLine={options.skipsFirstRow ? 2 : 1} />
        ) : check.data ? (
          <CheckStep options={options} fields={columns.filter(Boolean)} rows={check.data.rows} needsPeriod={format.needsPeriod} isBusy={run.isPending} onBack={check.reset} onImport={() => run.mutate()} />
        ) : content ? (
          <ColumnsStep options={options} format={format} content={content} columns={columns} isBusy={check.isPending} onChange={setColumns} onBack={restart} onContinue={() => check.mutate()} />
        ) : (
          <FileStep
            form={form}
            formats={formats}
            format={format}
            onRead={(read) => {
              setColumns(Array.from({ length: read.columnCount }, (_, column) => format.columns[column] ?? ''));
              setContent(read);
            }}
          />
        )}
      </div>
      <div className="col-md-4">
        <FieldsCard format={format} />
        <ExamplesCard formats={formats} />
      </div>
    </div>
  );
}
