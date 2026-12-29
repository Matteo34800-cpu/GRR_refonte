import { useState, type ReactNode, type SubmitEvent } from 'react';
import { useNavigate } from 'react-router';

import { ApiError } from '../../shared/api/client';
import { useI18n } from '../../shared/i18n/i18n';
import { CaptchaField } from '../../shared/ui/CaptchaField';
import { Icon } from '../../shared/ui/Dropdown';
import { SuccessMessage } from '../../shared/ui/SuccessMessage';
import { ErrorMessage } from '../bookings/BookingSheet';
import { useRequestForm, useSendRequest, type BookingRequestInput, type RequestFormData } from './api';
import './request-form.css';
import { durationOf, validate, type RequestErrors, type RequestValues } from './validation';

const HOURS = Array.from({ length: 23 }, (_, index) => index + 1);

/** Demande de réservation, pour ceux qui ne peuvent pas réserver eux-mêmes. */
export function BookingRequestPage() {
  const { t, locale } = useI18n();
  const { data: form, error } = useRequestForm();
  // Un formulaire neuf après chaque demande enregistrée, une nouvelle image après chaque envoi
  const [attempt, setAttempt] = useState(0);
  const [sentCount, setSentCount] = useState(0);
  const sending = useSendRequest(() => setAttempt((count) => count + 1));

  if (error instanceof ApiError && error.status === 403) {
    return (
      <div className="alert alert-danger" role="alert">
        Accès réservé
      </div>
    );
  }
  return (
    <div id="page-resa" className="col col-lg-12 col-md-12 col-xs-12">
      <div className="container">
        {(error ?? sending.error) && (
          <>
            <br />
            <ErrorMessage error={(error ?? sending.error)!} />
          </>
        )}
        {sending.isSuccess && (
          <>
            <br />
            <SuccessMessage>{t('demande_resa_enregistree')}</SuccessMessage>
          </>
        )}
        {form && (
          <>
            <div dangerouslySetInnerHTML={{ __html: form.introductionHtml }} />
            <RequestForm
              key={sentCount}
              form={form}
              captchaKey={attempt}
              isSending={sending.isPending}
              onSend={(input) => sending.mutate({ ...input, locale }, { onSuccess: () => setSentCount((count) => count + 1) })}
            />
          </>
        )}
      </div>
    </div>
  );
}

interface Props {
  form: RequestFormData;
  captchaKey: number;
  isSending: boolean;
  onSend: (input: Omit<BookingRequestInput, 'locale'>) => void;
}

function RequestForm({ form, captchaKey, isSending, onSend }: Props) {
  const { t } = useI18n();
  const navigate = useNavigate();
  const [values, setValues] = useState<RequestValues>(() => ({
    ...(form.requester ?? { lastName: '', firstName: '', email: '' }),
    phone: '', subject: '', areaId: '', roomId: '', date: form.today, hour: 1, minute: 0, durationHours: '1', durationMinutes: 0, captcha: '',
  }));
  const [isChecked, setIsChecked] = useState(false);
  const errors: RequestErrors = isChecked ? validate(values, form, t) : {};
  const area = form.areas.find(({ id }) => String(id) === values.areaId);
  const minutes = area ? minuteChoices(area.slotMinutes) : [];

  const change = (changes: Partial<RequestValues>) => setValues((current) => ({ ...current, ...changes }));
  const look = (field: keyof RequestValues, className: string) => `${className} ${errors[field] ? 'is-invalid' : ''}`;

  function submit(event: SubmitEvent) {
    event.preventDefault();
    setIsChecked(true);
    if (Object.keys(validate(values, form, t)).length === 0) {
      const { lastName, firstName, email, phone, subject, date, hour, minute, captcha } = values;
      onSend({ lastName, firstName, email: email.trim(), phone, subject, date, hour, minute, captcha, roomId: Number(values.roomId), durationMinutes: durationOf(values) });
      change({ captcha: '' });
    }
  }

  const contactField = (field: 'lastName' | 'firstName' | 'email' | 'phone', icon: string, placeholder: string, input: { type?: string; maxLength?: number } = {}) => (
    <div className="form-group">
      <div className="input-group">
        <div className="input-group-addon">
          <Icon name={icon} />
        </div>
        <input
          type="text"
          {...input}
          className={look(field, 'form-control')}
          placeholder={placeholder}
          aria-label={placeholder}
          value={values[field]}
          onChange={(event) => change({ [field]: event.target.value })}
        />
      </div>
      <Problem>{errors[field]}</Problem>
    </div>
  );

  return (
    <form id="frmContact" noValidate onSubmit={submit}>
      <div id="formContact">
        <div className="row">
          <fieldset>
            <legend>
              <b>Vos coordonnées</b>
            </legend>
            <div className="col col-lg-6 col-md-6 col-xs-12">
              {contactField('lastName', 'user', 'Votre nom')}
              {contactField('firstName', 'user', 'Votre prénom')}
            </div>
            <div className="col col-lg-6 col-md-6 col-xs-12">
              {contactField('email', 'at', 'Votre adresse de courriel', { type: 'email', maxLength: 255 })}
              {contactField('phone', 'phone', 'Votre numéro de téléphone', { maxLength: 14 })}
            </div>
          </fieldset>
        </div>
        <div className="row">
          <fieldset>
            <legend>
              <b>Réservation</b>
            </legend>
            <label htmlFor="sujet">Sujet :</label>
            <textarea className={look('subject', 'form-control')} id="sujet" cols={30} rows={4} value={values.subject} onChange={(event) => change({ subject: event.target.value })} />
            <Problem>{errors.subject}</Problem>
            <br />
            <label htmlFor="area">Domaines : </label>
            <select
              id="area"
              className={look('areaId', 'form-control')}
              value={values.areaId}
              onChange={(event) => {
                const chosen = form.areas.find(({ id }) => String(id) === event.target.value);
                change({ areaId: event.target.value, roomId: String(chosen?.rooms[0]?.id ?? ''), minute: 0, durationMinutes: 0 });
              }}
            >
              <option value="">SELECTIONNER UN DOMAINE </option>
              {form.areas.map(({ id, name }) => (
                <option key={id} value={id}>
                  {name}
                </option>
              ))}
            </select>
            <Problem>{errors.areaId}</Problem>
            <label htmlFor="room">Ressources : </label>
            <select id="room" className={look('roomId', 'form-control')} value={values.roomId} onChange={(event) => change({ roomId: event.target.value })}>
              {!area && <option value="">SELECTIONNER UNE RESSOURCE </option>}
              {area?.rooms.length === 0 && <option value="">Aucune ressource accessible dans ce domaine</option>}
              {area?.rooms.map(({ id, name }) => (
                <option key={id} value={id}>
                  {name}
                </option>
              ))}
            </select>
            <Problem>{errors.roomId}</Problem>
          </fieldset>
        </div>
        <div className="row">
          <div className="col col-lg-6 col-md-6 col-xs-12">
            <div className="form-group">
              <div className="input-group">
                <legend>
                  <b> Date :</b>
                </legend>
                <input
                  type="date"
                  id="start_date"
                  aria-label={t('date')}
                  className={look('date', 'form-control form-control-sm w-auto d-inline-block')}
                  min={form.firstDay}
                  max={form.lastDay}
                  value={values.date}
                  onChange={(event) => change({ date: event.target.value })}
                />
                <br />
                <br />
                <label htmlFor="heure">Heure début :</label>
                <select id="heure" className="btn btn-default btn-sm" value={values.hour} onChange={(event) => change({ hour: Number(event.target.value) })}>
                  {HOURS.map((hour) => (
                    <option key={hour} value={hour}>
                      {String(hour).padStart(2, '0')}h
                    </option>
                  ))}
                </select>
                <MinuteSelect id="debdureemin" label="Minutes de début" choices={minutes} value={values.minute} onChange={(minute) => change({ minute })} />
              </div>
              <Problem>{errors.date}</Problem>
            </div>
            <div className="form-group">
              <div className="input-group">
                <label htmlFor="duree">Durée en heure :</label>
                <input
                  type="number"
                  id="duree"
                  min={0}
                  className={look('durationHours', 'btn btn-default btn-sm')}
                  value={values.durationHours}
                  onChange={(event) => change({ durationHours: event.target.value })}
                />
                <label htmlFor="dureemin"> et </label>
                <MinuteSelect id="dureemin" choices={minutes} value={values.durationMinutes} onChange={(durationMinutes) => change({ durationMinutes })} />
              </div>
              <Problem>{errors.durationHours}</Problem>
              {form.needsCaptcha && (
                <>
                  <br />
                  <CaptchaField key={captchaKey} className={look('captcha', '')} value={values.captcha} onChange={(captcha) => change({ captcha })} />
                  <Problem>{errors.captcha}</Problem>
                </>
              )}
              <br />
              <br />
              <div>
                <button className="btn btn-primary" type="submit" disabled={isSending}>
                  Envoyer la demande de réservation
                </button>{' '}
                <button className="btn btn-danger" type="button" onClick={() => navigate(-1)}>
                  Retour
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </form>
  );
}

function Problem({ children }: { children: ReactNode }) {
  return children ? (
    <div className="invalid-feedback" role="alert">
      {children}
    </div>
  ) : null;
}

/** Minutes où un créneau du domaine peut commencer. */
function minuteChoices(slotMinutes: number): number[] {
  return Array.from({ length: Math.ceil(60 / slotMinutes) }, (_, index) => index * slotMinutes);
}

function MinuteSelect({ id, label, choices, value, onChange }: { id: string; label?: string; choices: number[]; value: number; onChange: (minute: number) => void }) {
  return (
    <select id={id} aria-label={label} className="btn btn-default btn-sm" value={value} onChange={(event) => onChange(Number(event.target.value))}>
      {choices.map((minute) => (
        <option key={minute} value={minute}>
          {minute} min
        </option>
      ))}
    </select>
  );
}
