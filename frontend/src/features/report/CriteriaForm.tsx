import { useState, type SubmitEvent } from 'react';

import { useI18n } from '../../shared/i18n/i18n';
import { withEmptyConditions, type ReportChoices, type ReportContent } from './address';
import type { Condition, ReportForm } from './api';
import { useFieldNames } from './fieldNames';

const CONTENTS: { content: ReportContent; label: string }[] = [
  { content: 'entries', label: 'report_only' },
  { content: 'summary', label: 'summary_only' },
  { content: 'both', label: 'report_and_summary' },
];

const FULL_ROW = 'col col-lg-12 col-md-12 col-xs-12';
const LABEL = 'col col-lg-4 col-md-4 col-xs-12';
const VALUE = 'col col-lg-8 col-md-8 col-xs-12';

interface Props {
  form: ReportForm;
  initial: ReportChoices;
  onSearch: (choices: ReportChoices) => void;
}

export function CriteriaForm({ form, initial, onSearch }: Props) {
  const { t } = useI18n();
  const { searchable, groups } = useFieldNames(form);
  const [choices, setChoices] = useState(() => ({ ...initial, conditions: withEmptyConditions(initial.conditions) }));
  const change = (changes: Partial<ReportChoices>) => setChoices({ ...choices, ...changes });
  const changeCondition = (index: number, changes: Partial<Condition>) =>
    change({ conditions: choices.conditions.map((condition, position) => (position === index ? { ...condition, ...changes } : condition)) });

  function submit(event: SubmitEvent) {
    event.preventDefault();
    onSearch(choices);
  }

  const dateField = (name: 'start' | 'end', label: string) => (
    <>
      <div className={LABEL}>
        <label htmlFor={`report-${name}`} className="fw-normal">
          {t(label)}
          {t('deux_points')}
        </label>
      </div>
      <div className={VALUE}>
        <input
          type="date"
          id={`report-${name}`}
          className="form-control form-control-sm w-auto d-inline-block"
          value={choices[name]}
          onChange={(event) => change({ [name]: event.target.value })}
          required
        />
      </div>
    </>
  );

  return (
    <form id="frmReport" onSubmit={submit}>
      {dateField('start', 'report_start')}
      {dateField('end', 'report_end')}
      {[true, false].map((matchesAll) => (
        <div key={String(matchesAll)} className={FULL_ROW}>
          <label className="fw-normal m-0">
            <input type="radio" name="matchesAll" checked={choices.matchesAll === matchesAll} onChange={() => change({ matchesAll })} />{' '}
            {t(matchesAll ? 'valide_toutes_les_conditions_suivantes' : 'valide_au_moins_une_des_conditions_suivantes')}
          </label>
        </div>
      ))}
      {choices.conditions.map(({ field, contains, text }, index) => (
        <div key={index} className={FULL_ROW}>
          <div className="form-inline">
            <div className="form-group">
              <select className="form-control" aria-label={`${t('choose')} ${index + 1}`} value={field} onChange={(event) => changeCondition(index, { field: event.target.value })}>
                <option value="">{t('choose')}</option>
                {searchable.map(({ field: value, name }) => (
                  <option key={value} value={value}>
                    {name}
                  </option>
                ))}
              </select>
            </div>{' '}
            <div className="form-group">
              <select
                className="form-control"
                aria-label={`${t('contient')} ${index + 1}`}
                value={contains ? '1' : '0'}
                onChange={(event) => changeCondition(index, { contains: event.target.value === '1' })}
              >
                <option value="1">{t('contient') + t('deux_points')}</option>
                <option value="0">{t('ne_contient_pas') + t('deux_points')}</option>
              </select>
            </div>{' '}
            <div className="form-group">
              <input className="form-control" type="text" size={20} aria-label={`Texte ${index + 1}`} value={text} onChange={(event) => changeCondition(index, { text: event.target.value })} />
            </div>
          </div>
        </div>
      ))}
      <p>
        {t('include')}
        {t('deux_points')}
      </p>
      {CONTENTS.map(({ content, label }) => (
        <div key={content} className={FULL_ROW}>
          <label className="fw-normal m-0">
            <input type="radio" name="content" checked={choices.content === content} onChange={() => change({ content })} /> {t(label)}
          </label>
        </div>
      ))}
      <div className={LABEL}>
        <label htmlFor="report-group" className="fw-normal">
          {t('summarize_by')} {t('summarize_by_precisions')}
          {t('deux_points')}
        </label>
      </div>
      <div className={VALUE}>
        <select className="form-control" id="report-group" value={choices.groupBy} onChange={(event) => change({ groupBy: event.target.value })}>
          {groups.map(({ field, name }) => (
            <option key={field} value={field}>
              {name}
            </option>
          ))}
        </select>
      </div>
      <div>
        <button className="btn btn-primary" type="submit">
          {t('submit')}
        </button>
      </div>
    </form>
  );
}
