import { useMutation } from '@tanstack/react-query';
import { useState, type FormEvent } from 'react';

import { api } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import { FormRow, SelectField, TextField } from '../form/fields';
import type { Form } from '../form/useForm';
import { useToasts } from '../toast';
import { formatName, type CsvContent, type ImportFormat, type ImportOptions } from './model';
import { StepCard } from './StepCard';

interface Props {
  form: Form<ImportOptions>;
  formats: ImportFormat[];
  format: ImportFormat;
  onRead: (content: CsvContent) => void;
}

/** Choix de ce que l'on importe et du fichier. */
export function FileStep({ form, formats, format, onRead }: Props) {
  const { t } = useI18n();
  const toasts = useToasts();
  const { values, change, bind } = form;
  const [file, setFile] = useState<File | null>(null);
  const read = useMutation({
    mutationFn: async (chosen: File) => {
      const body = new FormData();
      body.append('file', chosen);
      body.append('separator', values.separator);
      return { fileName: chosen.name, ...(await api.post<Omit<CsvContent, 'fileName'>>('/admin/import/file', body)) };
    },
    onSuccess: onRead,
    onError: toasts.failed,
  });

  function submit(event: FormEvent) {
    event.preventDefault();
    if (!file) {
      toasts.show('error', t('admin_import_users_csv11'));
    } else if (format.needsPeriod && values.lastDay < values.firstDay) {
      toasts.show('error', t('admin_import_periode_ordre'));
    } else {
      read.mutate(file);
    }
  }

  const types = [...new Set(formats.map(({ type }) => type))].sort();
  return (
    <form className="form-horizontal" onSubmit={submit}>
      <StepCard step={1} icon="file-import">
        <div className="alert alert-info">
          <p className="mb-2">{t('admin_import_format_csv')}</p>
          <p className="mb-0">{t('admin_import_sauvegarde')}</p>
        </div>
        <hr />
        <SelectField
          id="p_type"
          label={t('admin_import_quoi')}
          value={values.type}
          onChange={(type) => change({ type, format: formats.find((other) => other.type === type)?.format ?? '' })}
          choices={types.map((type) => [type, t(`admin_import_type_${type}`)])}
        />
        <hr />
        <SelectField
          {...bind('format')}
          id="p_format"
          label={t('admin_import_quel_format')}
          choices={formats.filter(({ type }) => type === values.type).map((choice) => [choice.format, formatName(choice.format, t)])}
        />
        {format.needsPeriod && (
          <>
            <p className="text-muted">{t('admin_import_periode_explication')}</p>
            <TextField {...bind('firstDay')} id="p_date_debut" label={t('admin_import_date_debut')} type="date" required />
            <TextField {...bind('lastDay')} id="p_date_fin" label={t('admin_import_date_fin')} type="date" required />
          </>
        )}
        <hr />
        <FormRow id="p_import_file" label={t('select_fichier')}>
          <div className="custom-file">
            <input type="file" accept=".csv,.txt" className="custom-file-input" id="p_import_file" onChange={(event) => setFile(event.target.files?.[0] ?? null)} />
            <span className="custom-file-label">{file?.name ?? t('select_fichier')}</span>
          </div>
        </FormRow>
        <hr />
        <FormRow id="p_sepateur_champs" label={t('admin_import_separateur')}>
          <input id="p_sepateur_champs" className="form-control" required maxLength={1} value={values.separator} onChange={(event) => change({ separator: event.target.value })} />
          <small className="form-text text-muted">{t('admin_import_exemple')} 2026-01-01;08h00;10h00;Salle 1;Réunion;A</small>
        </FormRow>
        <FormRow id="p_sepateur_multiples" label={t('admin_import_separateur_multiples')}>
          <input id="p_sepateur_multiples" className="form-control" required maxLength={1} value={values.multipleSeparator} onChange={(event) => change({ multipleSeparator: event.target.value })} />
          <small className="form-text text-muted">{t('admin_import_exemple')} Groupe1,Groupe2,Groupe3</small>
        </FormRow>
        <FormRow id="p_ignorer_premiere_ligne" label={t('admin_import_ignorer_premiere_ligne')}>
          <input type="checkbox" id="p_ignorer_premiere_ligne" className="form-check-input" checked={values.skipsFirstRow} onChange={(event) => change({ skipsFirstRow: event.target.checked })} />
          <small className="form-text text-muted">{t('admin_import_ignorer_premiere_ligne_aide')}</small>
        </FormRow>
        <hr />
        <div className="text-right">
          <button type="submit" className="btn btn-primary" disabled={read.isPending}>
            <i className="fas fa-upload mr-1" />
            {t('submit')}
          </button>
        </div>
      </StepCard>
    </form>
  );
}
