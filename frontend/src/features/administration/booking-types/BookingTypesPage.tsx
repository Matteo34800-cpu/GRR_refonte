import { useState, type FormEvent } from 'react';
import { Link } from 'react-router';

import { api } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import type { Column } from '../../../shared/ui/table/columns';
import { DataTable } from '../../../shared/ui/table/DataTable';
import { DeletionDialog } from '../form/DeletionDialog';
import { Select } from '../form/fields';
import { useSave } from '../form/useSave';
import { adminUrl } from '../menu';
import { useBookingTypes, type BookingTypeList, type BookingTypeRow } from './api';
import { useAvailabilityChoices } from './availability';

type Row = BookingTypeList['types'][number];

export function BookingTypesPage() {
  const { t } = useI18n();
  const { types, missingLetters } = useBookingTypes();
  const availability = new Map(useAvailabilityChoices());
  const [toDelete, setToDelete] = useState<BookingTypeRow | null>(null);
  const remove = useSave((id: number) => api.delete(`/admin/booking-types/${id}`));

  const columns: Column<Row>[] = [
    { title: t('type_num'), text: ({ letter }) => letter },
    { title: t('type_name'), text: ({ name }) => name },
    { title: t('type_color'), text: ({ backgroundColor }) => backgroundColor, render: () => null, style: ({ backgroundColor }) => ({ backgroundColor }) },
    { title: t('type_order'), text: ({ position }) => String(position), sortBy: ({ position }) => position },
    { title: t('disponible_pour'), text: ({ minimumLevel }) => availability.get(minimumLevel) ?? '' },
    { title: t('action'), text: () => '', render: (type) => <Actions type={type} onDelete={() => setToDelete(type)} /> },
  ];

  return (
    <>
      <div className="callout callout-info">{t('admin_type_explications')}</div>
      <MissingTypes letters={missingLetters} />
      <div className="card">
        <div className="card-header">
          <Link className="btn btn-success" to={adminUrl('admin_type_modify')}>
            <i className="icon fa fa-plus" /> {t('display_add_type')}
          </Link>
        </div>
        <div className="card-body p-0">
          <DataTable columns={columns} rows={types} rowKey={({ id }) => id} initialPageSize={25} />
        </div>
      </div>
      <MergeCard types={types} />
      {toDelete && <DeletionDialog name={toDelete.letter} onConfirm={() => remove.mutate(toDelete.id)} onClose={() => setToDelete(null)} />}
    </>
  );
}

function MissingTypes({ letters }: { letters: string[] }) {
  const { t } = useI18n();
  const named = letters.filter(Boolean);
  return (
    letters.length > 0 && (
      <div className="alert alert-warning" role="alert">
        <h4>
          <i className="icon fa fa-warning" /> {t('type_resa_manquant_titre')}
        </h4>
        {named.length > 0 ? `${t('type_resa_manquant_msg')} ${named.join(', ')}` : t('type_resa_vide_msg')}
      </div>
    )
  );
}

function Actions({ type, onDelete }: { type: Row; onDelete: () => void }) {
  const { t } = useI18n();
  return (
    <div className="btn-group btn-group-md" role="group">
      <Link to={`${adminUrl('admin_type_modify')}&p_id_type=${type.id}`} className="btn btn-primary" title={t('edit')}>
        <i className="icon fa fa-edit" />
      </Link>
      <button type="button" className="btn btn-danger" disabled={type.whyKept !== null} title={t(type.whyKept ?? 'delete')} onClick={onDelete}>
        <i className="icon fa fa-trash" />
      </button>
    </div>
  );
}

/** Donne aux réservations d'un type un autre type, puis supprime le premier. */
function MergeCard({ types }: { types: BookingTypeRow[] }) {
  const { t } = useI18n();
  const [chosen, setChosen] = useState<{ from?: number; into?: number }>({});
  const merge = useSave(
    ({ from, into }: { from: number; into: number }) => api.post(`/admin/booking-types/${from}/merge`, { into }),
    () => setChosen({}),
  );
  const first = types[0]?.id ?? 0;
  const from = chosen.from ?? first;
  const into = chosen.into ?? first;
  const choices = types.map(({ id, letter, name }) => [id, `${letter} - ${name}`] as const);

  function submit(event: FormEvent) {
    event.preventDefault();
    merge.mutate({ from, into });
  }

  return (
    <div className="card">
      <div className="card-header">{t('admin_type_fusion_titre')}</div>
      <div className="card-body">
        <form onSubmit={submit}>
          <div className="row align-items-center">
            <div className="col-auto">{t('admin_type_fusion_de')}</div>
            <div className="col-2">
              <Select aria-label={t('admin_type_fusion_de')} value={from} onChange={(id) => setChosen({ ...chosen, from: id })} choices={choices} />
            </div>
            <div className="col-auto">{t('admin_type_fusion_avec')}</div>
            <div className="col-2">
              <Select aria-label={t('admin_type_fusion_avec')} value={into} onChange={(id) => setChosen({ ...chosen, into: id })} choices={choices} />
            </div>
            <div className="col-auto">
              <button type="submit" className="btn btn-warning btn-md" disabled={merge.isPending}>
                <i className="icon fa fa-retweet" /> {t('admin_type_fusionner')}
              </button>
            </div>
          </div>
        </form>
        <p>
          <small>{t('admin_type_fusion_explain')}</small>
        </p>
      </div>
    </div>
  );
}
