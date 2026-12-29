import { useMutation, useQueryClient, useSuspenseQuery } from '@tanstack/react-query';
import type { FormEvent } from 'react';

import { api } from '../../../shared/api/client';
import { today, type CalendarDate } from '../../../shared/date';
import { useI18n } from '../../../shared/i18n/i18n';
import { CheckboxList } from '../form/CheckboxList';
import { FormRow, RadioChoices } from '../form/fields';
import { useForm, type Binding } from '../form/useForm';
import { useSave } from '../form/useSave';
import { useToasts } from '../toast';

type Mode = 'before' | 'after' | 'between';

interface Area {
  id: number;
  name: string;
}

const day = (date: CalendarDate) => date.split('-').reverse().join('/');

/** Suppression définitive des réservations d'une période, en deux temps : choix, puis confirmation avec le nombre de réservations. */
export function BulkDeletionPage() {
  const { t } = useI18n();
  const toasts = useToasts();
  const queryClient = useQueryClient();
  const { data: areas } = useSuspenseQuery({ queryKey: ['admin', 'bulk-deletion'], queryFn: () => api.get<Area[]>('/admin/bulk-deletion') });
  const form = useForm<{ mode: Mode; firstDay: CalendarDate; lastDay: CalendarDate; areas: number[] }>({ mode: 'before', firstDay: today(), lastDay: today(), areas: [] });
  const { mode, firstDay, lastDay } = form.values;
  const request = { areas: form.values.areas, ...(mode === 'before' ? {} : { firstDay }), ...(mode === 'after' ? {} : { lastDay }) };
  const preview = useMutation({ mutationFn: () => api.post<{ areaId: number; count: number }[]>('/admin/bulk-deletion/preview', request), onError: toasts.failed });
  const remove = useSave(
    () => api.post<{ deleted: number }>('/admin/bulk-deletion', request),
    () => {
      preview.reset();
      form.change({ areas: [] });
      return queryClient.invalidateQueries();
    },
    ({ deleted }) => t('admin_delete_entry_resultat', { '%nb%': deleted }),
  );

  if (preview.data) {
    const period = {
      before: `${t('admin_delete_entry_fin')} ${day(lastDay)}`,
      after: `${t('admin_delete_entry_debut')} ${day(firstDay)}`,
      between: t('admin_delete_entry_periode_entre', { '%debut%': day(firstDay), '%fin%': day(lastDay) }),
    }[mode];
    const counts = preview.data.map(({ areaId, count }) => ({ name: areas.find(({ id }) => id === areaId)?.name ?? '', count }));
    return <Confirmation period={period} counts={counts} isBusy={remove.isPending} onCancel={preview.reset} onConfirm={() => remove.mutate()} />;
  }
  return (
    <form
      className="card card-primary card-outline"
      onSubmit={(event: FormEvent) => {
        event.preventDefault();
        preview.mutate();
      }}
    >
      <div className="card-header">
        <h3 className="card-title">{t('admin_delete_entry')}</h3>
      </div>
      <div className="card-body">
        <p>{t('admin_delete_entry_expl')}</p>
        <div className="callout callout-warning py-2">
          <i className="fas fa-database text-warning" /> {t('admin_delete_entry_sauvegarde')}
        </div>
        <FormRow label={t('admin_delete_entry_mode')}>
          <div className="pt-2">
            <RadioChoices
 isStrong
              id="p_mode"
              {...form.bind('mode')}
              choices={[
                ['before', t('admin_delete_entry_mode_avant')],
                ['after', t('admin_delete_entry_mode_apres')],
                ['between', t('admin_delete_entry_mode_entre')],
              ]}
            />
          </div>
        </FormRow>
        {mode !== 'before' && <DayField id="p_date_debut" label={t('admin_delete_entry_debut')} {...form.bind('firstDay')} />}
        {mode !== 'after' && <DayField id="p_date_fin" label={t('admin_delete_entry_fin')} {...form.bind('lastDay')} />}
        <FormRow label={t('admin_delete_entry_domaines')}>
          <div className="pt-2">
            <CheckboxList id="p_domaine" groups={[{ options: areas }]} {...form.bind('areas')} />
          </div>
        </FormRow>
      </div>
      <div className="card-footer">
        <button type="submit" className="btn btn-warning float-right" disabled={preview.isPending}>
          <i className="fas fa-search" /> {t('admin_delete_entry_verifier')}
        </button>
      </div>
    </form>
  );
}

function DayField({ id, label, value, onChange }: { id: string; label: string } & Binding<CalendarDate>) {
  return (
    <FormRow id={id} label={label} columns={[4, 4]}>
      <div className="input-group">
        <div className="input-group-prepend">
          <span className="input-group-text">
            <i className="far fa-calendar-alt" />
          </span>
        </div>
        <input type="date" required id={id} className="form-control" value={value} onChange={(event) => onChange(event.target.value)} />
      </div>
    </FormRow>
  );
}

function Confirmation({ period, counts, isBusy, onCancel, onConfirm }: { period: string; counts: { name: string; count: number }[]; isBusy: boolean; onCancel: () => void; onConfirm: () => void }) {
  const { t } = useI18n();
  const total = counts.reduce((sum, { count }) => sum + count, 0);
  return (
    <div className="card card-danger card-outline">
      <div className="card-header">
        <h3 className="card-title">
          <i className="fas fa-exclamation-triangle text-danger" /> {t('admin_delete_entry_confirmer')} : <strong>{period}</strong>
        </h3>
      </div>
      <div className="card-body p-0">
        <table className="table table-sm table-striped mb-0">
          <thead>
            <tr>
              <th className="pl-3">{t('admin_delete_entry_domaine')}</th>
              <th className="text-right pr-3">{t('admin_delete_entry_nb')}</th>
            </tr>
          </thead>
          <tbody>
            {counts.map(({ name, count }) => (
              <tr key={name}>
                <td className="pl-3">{name}</td>
                <td className="text-right pr-3">
                  <span className={`badge ${count > 0 ? 'badge-danger' : 'badge-secondary'}`}>{count}</span>
                </td>
              </tr>
            ))}
          </tbody>
          <tfoot>
            <tr>
              <th className="pl-3">{t('admin_delete_entry_total')}</th>
              <th className="text-right pr-3">
                <span className="badge badge-danger">{total}</span>
              </th>
            </tr>
          </tfoot>
        </table>
      </div>
      <div className="card-footer">
        <button type="button" className="btn btn-default" onClick={onCancel}>
          {t('cancel')}
        </button>
        {total > 0 && (
          <button type="button" className="btn btn-danger float-right" disabled={isBusy} onClick={onConfirm}>
            <i className="fas fa-trash-alt" /> {t('admin_delete_entry_supprimer')}
          </button>
        )}
      </div>
    </div>
  );
}
