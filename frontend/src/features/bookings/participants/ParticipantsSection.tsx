import { useState } from 'react';

import { useI18n } from '../../../shared/i18n/i18n';
import { ErrorMessage } from '../../../shared/ui/ErrorMessage';
import type { BookingDetails } from '../api';
import { PersonName } from '../BookingSheet';
import { useParticipation } from './api';
import { RegistrationForm } from './RegistrationForm';

/** Inscrits à une réservation ouverte à des participants. */
export function ParticipantsSection({ booking, participants }: { booking: BookingDetails; participants: NonNullable<BookingDetails['participants']> }) {
  const { t } = useI18n();
  const [showsList, setShowsList] = useState(false);
  const [showsForm, setShowsForm] = useState(false);
  const participation = useParticipation(booking.id);
  const { max, people, includesViewer } = participants;
  const canToggle = booking.can.participate && (includesViewer || people.length < max);

  function toggle() {
    if (window.confirm(t(includesViewer ? 'participant_confirm_annulation' : 'participant_confirm_validation'))) {
      participation.mutate(!includesViewer);
    }
  }

  return (
    <>
      {participation.error && <ErrorMessage error={participation.error} />}
      <div>
        <h4>
          {t('participants')}
          {t('deux_points')}
        </h4>
        {canToggle && (
          <button type="button" className="btn btn-primary btn-xs" disabled={participation.isPending} onClick={toggle}>
            {t(includesViewer ? 'participant_annulation' : 'participant_validation')}
          </button>
        )}
      </div>
      <div>
        <p>
          <b>
            {t('participant_inscrit')}
            {t('deux_points')}
          </b>{' '}
          {people.length}/{max}
        </p>
        <button type="button" className="btn btn-primary btn-sm" aria-expanded={showsList} onClick={() => setShowsList(!showsList)}>
          {t(showsList ? 'participant_list_hide' : 'participant_list')}
        </button>
        {showsList && (
          <p>
            {people.map((person, index) => (
              <span key={index} className="participant">
                <PersonName person={person} />
              </span>
            ))}
          </p>
        )}{' '}
        {booking.can.registerOthers && (
          <>
            <button type="button" className="btn btn-primary btn-sm" aria-expanded={showsForm} onClick={() => setShowsForm(!showsForm)}>
              {t(showsForm ? 'participant_register_form_hide' : 'participant_register_form')}
            </button>
            {showsForm && <RegistrationForm bookingId={booking.id} onSaved={() => setShowsForm(false)} />}
            <hr />
          </>
        )}
      </div>
    </>
  );
}
