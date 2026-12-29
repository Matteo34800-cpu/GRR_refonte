import { useState, type FormEvent } from 'react';
import { Link } from 'react-router';

import { api } from '../../../shared/api/client';
import { dateParts, type CalendarDate } from '../../../shared/date';
import { useI18n } from '../../../shared/i18n/i18n';
import { Select } from '../form/fields';
import { useSave } from '../form/useSave';
import { useTextParam } from '../usePageParams';
import { CycleLayout } from './CycleLayout';
import { MonthTables } from './MonthTables';
import { useCycle } from './useCycle';

const PAGE = '?p=admin_calend_jour_cycle3';
const TITLE_LENGTH = 20;
const isNumber = (name: string) => /^[1-9]\d*$/.test(name);

/** Montre le cycle, et change un jour à la fois. */
export function CycleNamesPage() {
  const { t } = useI18n();
  const { firstDay, lastDay, length, days } = useCycle();
  const selected = useTextParam('p_date') ?? '';
  return (
    <CycleLayout tab={3}>
      <p className="text-muted">{t('explication_Jours_Cycles3')}</p>
      <p className="text-muted">{t('explication_Jours_Cycles4')}</p>
      {selected >= firstDay && selected <= lastDay && <DayForm key={selected} day={selected} name={days[selected] ?? null} length={length} />}
      <MonthTables firstDay={firstDay} lastDay={lastDay} renderDay={(day) => <DayCell key={day} day={day} name={days[day] ?? null} isSelected={day === selected} />} />
    </CycleLayout>
  );
}

function DayCell({ day, name, isSelected }: { day: CalendarDate; name: string | null; isSelected: boolean }) {
  const { t } = useI18n();
  const shortName = name && (isNumber(name) ? t('rep_type_6').charAt(0).toUpperCase() + name : name.length > 5 ? `${name.slice(0, 3)}..` : name);
  return (
    <td className={`p-1 ${name === null ? 'table-danger' : 'table-success'} ${isSelected ? 'border border-primary' : ''}`}>
      <Link to={`${PAGE}&p_date=${day}`} className="d-block text-reset" title={name === null ? t('Cette_journee_ne_correspond_pas_a_un_jour_cycle') : `${t('jour_cycle')} ${name}`}>
        <span className="small">{dateParts(day).day}</span>
        <br />
        {shortName ? (
          <strong className="small">{shortName}</strong>
        ) : (
          <span className="small">
            <i className="fas fa-times text-danger" />
          </span>
        )}
      </Link>
    </td>
  );
}

type Kind = 'none' | 'number' | 'title';

function DayForm({ day, name, length }: { day: CalendarDate; name: string | null; length: number }) {
  const { t } = useI18n();
  const [kind, setKind] = useState<Kind>(name === null ? 'none' : isNumber(name) ? 'number' : 'title');
  const [number, setNumber] = useState(kind === 'number' ? Number(name) : 1);
  const [title, setTitle] = useState(kind === 'title' ? (name ?? '') : '');
  const save = useSave(() => api.put(`/admin/cycle-days/${day}`, { name: { none: null, number: String(number), title }[kind] }));

  const radio = (value: Kind, label: string) => (
    <div className="custom-control custom-radio mr-2">
      <input type="radio" className="custom-control-input" name="p_selection" id={`p_selection_${value}`} checked={kind === value} onChange={() => setKind(value)} />
      <label className="custom-control-label font-weight-normal" htmlFor={`p_selection_${value}`}>
        {label}
      </label>
    </div>
  );

  return (
    <form
      className="card card-secondary mb-4"
      onSubmit={(event: FormEvent) => {
        event.preventDefault();
        save.mutate();
      }}
    >
      <div className="card-header">
        <h3 className="card-title">
          <i className="far fa-calendar-check" /> {t('Journee_du')}
          {day.split('-').reverse().join('/')}
        </h3>
      </div>
      <div className="card-body">
        <div className="mb-2">{radio('none', t('Cette_journee_ne_correspond_pas_a_un_jour_cycle'))}</div>
        <div className="form-inline mb-2">
          {radio('number', t('nouveau_jour_cycle'))}
          <Select
            className="form-control form-control-sm"
            aria-label={t('nouveau_jour_cycle')}
            choices={Array.from({ length }, (_, index) => [index + 1, String(index + 1)] as const)}
            value={number}
            onChange={(value) => {
              setNumber(value);
              setKind('number');
            }}
          />
        </div>
        <div className="form-inline">
          {radio('title', t('Nommer_journee_par_le_titre_suivant'))}
          <input
            type="text"
            className="form-control form-control-sm"
            aria-label={t('Nommer_journee_par_le_titre_suivant')}
            maxLength={TITLE_LENGTH}
            value={title}
            onFocus={() => setKind('title')}
            onChange={(event) => setTitle(event.target.value)}
          />
        </div>
      </div>
      <div className="card-footer">
        <Link to={PAGE} className="btn btn-default">
          {t('cancel')}
        </Link>
        <button type="submit" className="btn btn-primary float-right" disabled={save.isPending}>
          <i className="fas fa-save" /> {t('save')}
        </button>
      </div>
    </form>
  );
}
