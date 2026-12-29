import { useId, useState } from 'react';

import { useI18n } from '../../../shared/i18n/i18n';
import './dual-list.css';
import type { Binding } from './useForm';

export interface DualListItem<Id> {
  id: Id;
  name: string;
}

interface Props<Id> extends Binding<Id[]> {
  items: DualListItem<Id>[];
  /** Toujours à droite, sans pouvoir être retirés. */
  fixed?: DualListItem<string>[];
  availableLabel?: string;
  selectedLabel?: string;
  height?: number;
  isDisabled?: boolean;
}

/** Deux listes côte à côte : cliquer sur un élément le fait passer dans l'autre. */
export function DualList<Id extends string | number>({ items, fixed = [], value, onChange, availableLabel, selectedLabel, height = 300, isDisabled = false }: Props<Id>) {
  const add = (ids: Id[]) => onChange([...value, ...ids]);
  const remove = (ids: Id[]) => onChange(value.filter((id) => !ids.includes(id)));
  return (
    <div className="dual-list row">
      <List label={availableLabel} allLabel="admin_dual_tout_ajouter" sign=">>" items={items.filter(({ id }) => !value.includes(id))} onMove={add} {...{ height, isDisabled }} />
      <List label={selectedLabel} allLabel="admin_dual_tout_retirer" sign="<<" items={items.filter(({ id }) => value.includes(id))} fixed={fixed} onMove={remove} {...{ height, isDisabled }} />
    </div>
  );
}

interface ListProps<Id> {
  label?: string;
  allLabel: string;
  sign: string;
  items: DualListItem<Id>[];
  fixed?: DualListItem<string>[];
  onMove: (ids: Id[]) => void;
  height: number;
  isDisabled: boolean;
}

function List<Id extends string | number>({ label, allLabel, sign, items, fixed = [], onMove, height, isDisabled }: ListProps<Id>) {
  const { t } = useI18n();
  const id = useId();
  const [filter, setFilter] = useState('');
  const matches = ({ name }: { name: string }) => name.toLowerCase().includes(filter.trim().toLowerCase());
  const shown = items.filter(matches);
  const shownFixed = fixed.filter(matches);
  const total = items.length + fixed.length;
  const shownCount = shown.length + shownFixed.length;

  return (
    <div className="col-md-6">
      <label htmlFor={id}>{label}</label>
      <span className="dual-list-info">
        {total === 0 && t('admin_dual_vide')}
        {total > 0 && shownCount === total && t('admin_dual_info', { '{0}': total })}
        {shownCount < total && (
          <>
            <span className="badge badge-warning">{t('admin_dual_filtre')}</span> {t('admin_dual_info_filtre', { '{0}': shownCount, '{1}': total })}
          </>
        )}
      </span>
      {shownCount < total && (
        <button type="button" className="btn btn-sm float-right p-0" onClick={() => setFilter('')}>
          {t('admin_dual_tout_afficher')}
        </button>
      )}
      <input
        type="text"
        className="form-control"
        placeholder={t('admin_dual_filtrer')}
        aria-label={`${t('admin_dual_filtrer')} : ${label ?? ''}`}
        value={filter}
        onChange={(event) => setFilter(event.target.value)}
        // Entrée ne doit pas envoyer le formulaire pendant un filtrage
        onKeyDown={(event) => event.key === 'Enter' && event.preventDefault()}
      />
      <button type="button" className="btn btn-all btn-outline-secondary" title={t(allLabel)} aria-label={t(allLabel)} disabled={isDisabled} onClick={() => onMove(shown.map((item) => item.id))}>
        {sign}
      </button>
      <select
        multiple
        id={id}
        style={{ height }}
        disabled={isDisabled}
        value={[]}
        onChange={(event) => {
          const chosen = Array.from(event.target.selectedOptions, ({ value }) => value);
          onMove(shown.filter((item) => chosen.includes(String(item.id))).map((item) => item.id));
        }}
      >
        {shown.map((item) => (
          <option key={item.id} value={item.id}>
            {item.name}
          </option>
        ))}
        {shownFixed.map((item) => (
          <option key={`fixed-${item.id}`} disabled>
            {item.name}
          </option>
        ))}
      </select>
    </div>
  );
}
