import { calendarDate, dateParts, longDate, today } from '../../../shared/date';
import { useI18n } from '../../../shared/i18n/i18n';
import type { BookingFormData, BookingValues, RoomOption } from './api';
import { Checkbox, Field } from './Field';

interface Props {
  form: BookingFormData;
  room: RoomOption;
  values: BookingValues;
  onChange: (changes: Partial<BookingValues>) => void;
}

/** Options activées selon la ressource : participants, clé, courrier, emprunt. */
export function OptionFields({ form, room, values, onChange }: Props) {
  const { t } = useI18n();
  return (
    <>
      {room.defaultMaxParticipants !== null && (
        <Field label={t('nb_participant_max')} htmlFor="nbparticipantmax">
          <input
            className="form-control form-control-sm participant-count"
            id="nbparticipantmax"
            type="number"
            min={0}
            value={values.maxParticipants ?? room.defaultMaxParticipants}
            onChange={(event) => onChange({ maxParticipants: Math.round(Number(event.target.value)) })}
          />
          <small className="form-text text-muted d-block">{t('nb_participant_zero')}</small>
        </Field>
      )}
      {room.asksKey && (
        <Field label={t('status_clef')}>
          <Checkbox id="clef" label={t('msg_clef')} checked={values.isKeyGiven} onChange={(isKeyGiven) => onChange({ isKeyGiven })} />
        </Field>
      )}
      {form.asksMail && (
        <Field label={t('status_courrier')}>
          <Checkbox id="courrier" label={t('msg_courrier')} checked={values.isMailReceived} onChange={(isMailReceived) => onChange({ isMailReceived })} />
        </Field>
      )}
      {room.asksBorrowing && (
        <Field>
          <Checkbox
            id="statut_entry"
            label={<b>{t('signaler_reservation_en_cours')}</b>}
            checked={values.isBorrowed}
            onChange={(isBorrowed) => onChange({ isBorrowed })}
          />
        </Field>
      )}
    </>
  );
}

/** Réservation « sous réserve » : on choisit sa date limite à la création, ensuite on peut seulement la confirmer. */
export function ConfirmationField({ form, room, values, onChange }: Props) {
  const { t, locale } = useI18n();
  const isNew = form.mode === 'create' || form.mode === 'copy';
  if (room.confirmationDays === 0 || (!isNew && values.confirmBefore === null)) {
    return null;
  }
  const { year, month, day } = dateParts(today());
  const days = Array.from({ length: room.confirmationDays + 1 }, (_, index) => calendarDate(year, month, day + index));
  return (
    <div className="alert alert-danger">
      <label htmlFor="option_reservation">{t('reservation_a_confirmer_au_plus_tard_le')}</label>
      {isNew ? (
        <select
          className="form-control"
          id="option_reservation"
          value={values.confirmBefore ?? ''}
          onChange={(event) => onChange({ confirmBefore: event.target.value || null })}
        >
          <option value="">{t('reservation_confirmee')}</option>
          {days.map((date) => (
            <option key={date} value={date}>
              {longDate(date, locale)}
            </option>
          ))}
        </select>
      ) : (
        <>
          {' '}
          <b>{longDate(values.confirmBefore!, locale)}</b>
          <Checkbox id="option_reservation" label={t('confirmer_reservation')} checked={values.isConfirmed} onChange={(isConfirmed) => onChange({ isConfirmed })} />
        </>
      )}
      <b>{t('avertissement_reservation_a_confirmer')}</b>
    </div>
  );
}
