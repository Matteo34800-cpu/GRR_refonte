import type { FormEvent } from 'react';
import { useNavigate } from 'react-router';

import type { CalendarDate } from '../../../shared/date';
import { useI18n } from '../../../shared/i18n/i18n';
import { Icon } from '../../../shared/ui/Dropdown';
import { dayUrl } from '../address';

/** Accès direct au planning d'un jour. */
export function DateField({ date, area, room }: { date: CalendarDate; area: number; room: number | null }) {
  const { t } = useI18n();
  const navigate = useNavigate();

  function open(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const chosen = String(new FormData(event.currentTarget).get('date'));
    void navigate(dayUrl('jour', chosen, room ? { room } : { area }));
  }

  return (
    <form className="planning-date-field" onSubmit={open}>
      <input key={date} type="date" name="date" aria-label={t('date')} className="form-control form-control-sm w-auto d-inline-block" defaultValue={date} required />{' '}
      <button className="btn btn-default btn-sm" type="submit" aria-label={t('goto')}>
        <Icon name="angles-right" />
      </button>
    </form>
  );
}
