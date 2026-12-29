import { useState, type ReactNode, type SubmitEvent } from 'react';
import { useNavigate, useSearchParams } from 'react-router';

import { ApiError } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import { BbText } from '../../../shared/text/BbText';
import { Icon } from '../../../shared/ui/Dropdown';
import { PlanningColors } from '../../planning/PlanningColors';
import { useBookingFormat } from '../format';
import { usePlanningUrl } from '../usePlanningUrl';
import { useExchange, useExchangeChoices, useExchangePreview, type ExchangeableBooking, type MovedBooking, type Place } from './api';

/** Échange de deux réservations : on choisit la seconde, puis on confirme. */
export function ExchangePage() {
  const [query] = useSearchParams();
  const navigate = useNavigate();
  const id = Number(query.get('id'));
  const otherId = Number(query.get('id_alt'));
  const planningUrl = usePlanningUrl(id, query.get('page') ?? 'jour');
  const onLeave = () => void navigate(planningUrl);

  return otherId ? (
    <Confirmation id={id} otherId={otherId} onLeave={onLeave} />
  ) : (
    <Choice id={id} onLeave={onLeave} onChoose={(chosenId) => void navigate(`?${new URLSearchParams({ ...Object.fromEntries(query), id_alt: String(chosenId) })}`)} />
  );
}

function Choice({ id, onChoose, onLeave }: { id: number; onChoose: (id: number) => void; onLeave: () => void }) {
  const { t } = useI18n();
  const { data, error } = useExchangeChoices(id);
  const [chosenId, setChosenId] = useState<number | null>(null);
  if (error) {
    return <Refusal error={error} onLeave={onLeave} />;
  }
  if (!data) {
    return null;
  }

  function submit(event: SubmitEvent) {
    event.preventDefault();
    if (chosenId !== null) {
      onChoose(chosenId);
    }
  }

  const { booking, others, colors } = data;
  return (
    <form onSubmit={submit}>
      <PlanningColors colors={colors} />
      <p>{t('swap_entry_choose')}</p>
      <p>
        <em>{t('swap_entry_explain')}</em>
      </p>
      <table className="table table-bordered">
        <thead>
          <tr>
            <th>{t('Choose')}</th>
            <Headings />
          </tr>
          <tr className="info">
            <td>
              <Icon name="down-long" />
            </td>
            <Cells booking={booking} />
          </tr>
        </thead>
        <tbody>
          {others.map((other) => (
            <tr key={other.id}>
              <td>
                <input
                  type="radio"
                  name="id_alt"
                  required
                  aria-label={`${other.title} (${other.id})`}
                  checked={chosenId === other.id}
                  onChange={() => setChosenId(other.id)}
                />
              </td>
              <Cells booking={other} />
            </tr>
          ))}
        </tbody>
      </table>
      {others.length === 0 && (
        <div className="alert alert-warning" role="alert">
          {t('swap_entry_none')}
        </div>
      )}
      <Buttons onCancel={onLeave}>
        {others.length > 0 && (
          <button type="submit" className="btn btn-primary">
            {t('OK')}
          </button>
        )}
      </Buttons>
    </form>
  );
}

function Confirmation({ id, otherId, onLeave }: { id: number; otherId: number; onLeave: () => void }) {
  const { t } = useI18n();
  const { data, error } = useExchangePreview(id, otherId);
  const exchange = useExchange(id, otherId, () => {
    window.alert('Echange effectué correctement');
    onLeave();
  });
  const refusal = error ?? exchange.error;
  if (refusal) {
    return <Refusal error={refusal} onLeave={onLeave} />;
  }
  if (!data) {
    return null;
  }
  return (
    <>
      <PlanningColors colors={data.colors} />
      <p>
        <em>{t('swap_entry_explain')}</em>
      </p>
      <p>
        <strong>{t('swap_entry_confirm')}</strong>
      </p>
      <BeforeAfter booking={data.booking} isMain />
      <p>
        <strong>{t('swap_entry_confirm1')}</strong>
      </p>
      <BeforeAfter booking={data.other} />
      <Buttons onCancel={onLeave}>
        <button type="button" className="btn btn-primary" disabled={exchange.isPending} onClick={() => exchange.mutate()}>
          {t('OK')}
        </button>
      </Buttons>
    </>
  );
}

function BeforeAfter({ booking, isMain = false }: { booking: MovedBooking; isMain?: boolean }) {
  const { t } = useI18n();
  return (
    <table className="table table-bordered exchange-preview">
      <thead>
        <tr>
          <Headings />
        </tr>
      </thead>
      <tbody>
        <tr className={isMain ? 'info' : undefined}>
          <Cells booking={booking} />
        </tr>
        <tr className="fw-bold">
          <td>{t('swap_entry_apres')}</td>
          <PlaceCells place={booking.after} usesPeriods={booking.usesPeriods} />
          <td colSpan={2} />
        </tr>
      </tbody>
    </table>
  );
}

function Headings() {
  const { t } = useI18n();
  return ['description', 'date', 'fin_reservation', 'room', 'sum_by_creator', 'type'].map((key) => <th key={key}>{t(key)}</th>);
}

function Cells({ booking }: { booking: ExchangeableBooking }) {
  return (
    <>
      <td>
        {booking.title}
        <br />
        <i>
          <BbText text={booking.description} />
        </i>
      </td>
      <PlaceCells place={booking} usesPeriods={booking.usesPeriods} />
      <td>{booking.beneficiary}</td>
      <td className={`type${booking.color}`}>{booking.type}</td>
    </>
  );
}

function PlaceCells({ place, usesPeriods }: { place: Place; usesPeriods: boolean }) {
  const format = useBookingFormat();
  return (
    <>
      <td>{format.moment(place.start, usesPeriods)}</td>
      <td>{format.moment(place.end, usesPeriods)}</td>
      <td>{place.room}</td>
    </>
  );
}

function Buttons({ onCancel, children }: { onCancel: () => void; children: ReactNode }) {
  const { t } = useI18n();
  return (
    <p style={{ textAlign: 'center' }}>
      {children}{' '}
      <button type="button" className="btn btn-danger" onClick={onCancel}>
        {t('cancel')}
      </button>
    </p>
  );
}

function Refusal({ error, onLeave }: { error: Error; onLeave: () => void }) {
  const { t } = useI18n();
  return (
    <>
      <div className="alert alert-danger" role="alert">
        {t(error.message, error instanceof ApiError ? error.params : {})}
      </div>
      <p style={{ textAlign: 'center' }}>
        <button type="button" className="btn btn-primary" onClick={onLeave}>
          {t('back')}
        </button>
      </p>
    </>
  );
}
