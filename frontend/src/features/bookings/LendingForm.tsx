import { useMutation, useQueryClient } from '@tanstack/react-query';
import { useState, type SubmitEvent } from 'react';
import { Link } from 'react-router';

import { api } from '../../shared/api/client';
import { useI18n } from '../../shared/i18n/i18n';
import { Icon } from '../../shared/ui/Dropdown';
import { ErrorMessage } from '../../shared/ui/ErrorMessage';
import { refreshBookings, type BookingDetails, type Lending } from './api';
import { PersonName } from './BookingSheet';

const states = [
  { state: 'returned', label: 'signaler_reservation_en_cours_option_0' },
  { state: 'borrowed', label: 'signaler_reservation_en_cours_option_1' },
  { state: 'borrowedWithReminder', label: 'signaler_reservation_en_cours_option_2' },
] as const;

/** Le gestionnaire note au bas de la fiche si la ressource est rendue, si la clé est donnée et si le courrier est arrivé. */
export function LendingForm({ booking, lending, onDone }: { booking: BookingDetails; lending: Lending; onDone: () => void }) {
  const { t } = useI18n();
  const queryClient = useQueryClient();
  const [state, setState] = useState(lending.state);
  const [isKeyGiven, setIsKeyGiven] = useState(booking.isKeyGiven);
  const [isMailReceived, setIsMailReceived] = useState(booking.isMailReceived);
  const [remindsNow, setRemindsNow] = useState(false);
  const save = useMutation({
    mutationFn: () => api.put<{ remindedEmail: string | null }>(`/bookings/${booking.id}/lending`, { state, isKeyGiven, isMailReceived, remindsNow }),
    onSuccess: ({ remindedEmail }) => {
      if (remindedEmail) {
        window.alert(`${t('un_email_envoye')} ${remindedEmail}`);
      }
      onDone();
      return refreshBookings(queryClient);
    },
  });

  function submit(event: SubmitEvent) {
    event.preventDefault();
    save.mutate();
  }

  return (
    <form onSubmit={submit}>
      {save.error && <ErrorMessage error={save.error} />}
      <fieldset>
        <legend style={{ fontWeight: 'bold' }}>{t('reservation_en_cours')}</legend>
        <span className="larger">
          {t('signaler_reservation_en_cours')}
          {t('deux_points')}
        </span>
        <br />
        {t('explications_signaler_reservation_en_cours')}
        {lending.current && (
          <div>
            <b className="avertissement">
              <Icon name="hand" className="icone" /> {t('ressource_actuellement_empruntee')} {t('nom_emprunteur')}
              {t('deux_points')}
              <PersonName person={lending.current.borrower} />{' '}
              <Link to={`/vuereservation?id=${lending.current.bookingId}`}>
                {t('entryid')}
                {lending.current.bookingId}
              </Link>
            </b>
          </div>
        )}
        {states.map((option) => (
          <label key={option.state} className="sheet-choice lending-choice">
            <input
              type="radio"
              name="lending"
              checked={state === option.state}
              disabled={option.state === 'borrowedWithReminder' && !lending.canRemind}
              onChange={() => setState(option.state)}
            />
            {t(option.label)}
          </label>
        ))}
        {lending.canRemind ? (
          <label className="sheet-choice lending-choice">
            <input type="checkbox" checked={remindsNow} onChange={(event) => setRemindsNow(event.target.checked)} />
            {t('envoyer_maintenant_mail_retard')}
          </label>
        ) : (
          <i>({t('necessite_fonction_mail_automatique')})</i>
        )}
      </fieldset>
      {lending.tracksKey && <TrackedItem title="status_clef" label="msg_clef" checked={isKeyGiven} onChange={setIsKeyGiven} />}
      {lending.tracksMail && <TrackedItem title="status_courrier" label="msg_courrier" checked={isMailReceived} onChange={setIsMailReceived} />}
      <br />
      <div style={{ textAlign: 'center' }}>
        <button type="submit" className="btn btn-primary" disabled={save.isPending}>
          {t('save')}
        </button>
      </div>
    </form>
  );
}

function TrackedItem({ title, label, checked, onChange }: { title: string; label: string; checked: boolean; onChange: (isChecked: boolean) => void }) {
  const { t } = useI18n();
  return (
    <div>
      <br />
      <span className="larger">
        {t(title)}
        {t('deux_points')}
      </span>
      <label className="sheet-choice">
        <input type="checkbox" checked={checked} onChange={(event) => onChange(event.target.checked)} /> {t(label)}
      </label>
    </div>
  );
}
