import { useState, type SubmitEvent } from 'react';

import { useI18n } from '../../../shared/i18n/i18n';
import { ErrorMessage } from '../../../shared/ui/ErrorMessage';
import type { BookingDetails } from '../api';
import { useDecision } from './api';

const choices = [
  { label: 'accepter_resa', isAccepted: true, wholeSeries: false },
  { label: 'refuser_resa', isAccepted: false, wholeSeries: false },
  { label: 'accepter_resa_serie', isAccepted: true, wholeSeries: true },
  { label: 'refuser_resa_serie', isAccepted: false, wholeSeries: true },
] as const;

/** Décision du gestionnaire, au bas de la fiche d'une réservation en attente. */
export function ModerationForm({ booking, onDone }: { booking: BookingDetails; onDone: () => void }) {
  const { t } = useI18n();
  const [choice, setChoice] = useState<(typeof choices)[number]>(choices[0]);
  const [reason, setReason] = useState('');
  const decision = useDecision(onDone);

  function submit(event: SubmitEvent) {
    event.preventDefault();
    decision.mutate({ bookingIds: [booking.id], isAccepted: choice.isAccepted, wholeSeries: choice.wholeSeries, reason });
  }

  return (
    <form onSubmit={submit}>
      {decision.error && <ErrorMessage error={decision.error} />}
      <fieldset>
        <legend style={{ fontWeight: 'bold' }}>{t('moderate_entry')}</legend>
        <p>
          {choices
            .filter(({ wholeSeries }) => !wholeSeries || booking.series)
            .map((option) => (
              <label key={option.label} className="sheet-choice">
                <input type="radio" name="moderate" checked={choice === option} onChange={() => setChoice(option)} />
                {t(option.label)}
              </label>
            ))}
        </p>
        <p>
          <label htmlFor="moderation-reason">
            {t('justifier_decision_moderation')}
            {t('deux_points')}
          </label>
          <textarea className="form-control" id="moderation-reason" cols={40} rows={3} value={reason} onChange={(event) => setReason(event.target.value)} />
        </p>
      </fieldset>
      <br />
      <div style={{ textAlign: 'center' }}>
        <button type="submit" className="btn btn-primary" disabled={decision.isPending}>
          {t('save')}
        </button>
      </div>
    </form>
  );
}
