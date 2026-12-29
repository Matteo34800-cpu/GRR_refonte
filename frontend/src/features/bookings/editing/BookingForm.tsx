import { useState, type FormEvent } from 'react';

import { useI18n } from '../../../shared/i18n/i18n';
import { useCurrentUser } from '../../authentication/session';
import { FilePicker } from '../attachments/FilePicker';
import { useAvailability, useSaveBooking, type BookingFormData, type BookingValues, type ConflictDetails } from './api';
import { Availability } from './Availability';
import { BeneficiaryFields } from './BeneficiaryFields';
import './booking-form.css';
import { CustomFieldInput } from './CustomFieldInput';
import { Field, FieldError, RequiredMark } from './Field';
import { ConfirmationField, OptionFields } from './OptionFields';
import { RepetitionCard } from './RepetitionCard';
import { RoomFields } from './RoomFields';
import { TimeFields } from './TimeFields';
import { TypeField } from './TypeField';
import { customFieldValue, fieldErrors, initialValues, placePayload, savePayload, selection } from './values';

const titles = { create: 'addentry', change: 'editentry', changeSeries: 'editseries', copy: 'copyentry' };

interface Props {
  form: BookingFormData;
  onSaved: (values: BookingValues) => void;
  onCancel: () => void;
}

export function BookingForm({ form, onSaved, onCancel }: Props) {
  const { t } = useI18n();
  const user = useCurrentUser();
  const [values, setValues] = useState(() => initialValues(form, user ? `${user.firstName} ${user.lastName}` : ''));
  const [chosenFile, setChosenFile] = useState<File | null>(null);
  const [showsErrors, setShowsErrors] = useState(false);
  const { area, rooms, room } = selection(form, values.roomIds);
  const attachment = room.canAttach ? chosenFile : null;
  const save = useSaveBooking(form.id, attachment, () => onSaved(values));
  const availability = useAvailability(form.id, placePayload(form, values));

  const errors = fieldErrors(form, values, t);
  const shownErrors = showsErrors ? errors : {};
  const hidesDescription = area.description === 'hidden';

  function change(changes: Partial<BookingValues>) {
    setValues((current) => ({ ...current, ...changes }));
    save.reset();
  }

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setShowsErrors(true);
    const firstField = Object.keys(errors)[0];
    if (firstField) {
      (event.currentTarget.elements.namedItem(firstField) as HTMLElement | null)?.focus();
    } else {
      save.mutate(savePayload(form, values));
    }
  }

  const saveConflicts = save.error?.status === 409 ? (save.error.details as ConflictDetails) : null;

  return (
    <>
      {rooms.some(({ isModerated }) => isModerated) && (
        <h3>
          <span className="texte_ress_moderee">{t('reservations_moderees')}</span>
        </h3>
      )}
      <form id="main" noValidate onSubmit={submit}>
        <div className={`row2 pt-3${form.isCentered ? ' form-layout-centered' : ''}`}>
          <div className="col col-sm-6 col-xs-12">
            <div className="card mb-3">
              <div className="card-header">
                <h2 className="h5 mb-0">{t(titles[form.mode])}</h2>
              </div>
              <div className="card-body">
                <BeneficiaryFields form={form} area={area} room={room} values={values} error={shownErrors.benef_ext_nom} onChange={change} />

                <label htmlFor="name">
                  {t('namebooker')}
                  {area.title !== 'optional' && <RequiredMark />}
                  {t('deux_points')}
                </label>
                <input
                  id="name"
                  className={`pleine form-control${shownErrors.name ? ' is-invalid' : ''}`}
                  maxLength={80}
                  autoFocus
                  value={values.title}
                  onChange={(event) => change({ title: event.target.value })}
                />
                <FieldError message={shownErrors.name} />

                {!hidesDescription && (
                  <div>
                    <label htmlFor="description">
                      {t('fulldescription')}
                      {area.description === 'required' && <RequiredMark />}
                      {t('deux_points')}
                    </label>
                    <textarea
                      id="description"
                      className={`pleine form-control${shownErrors.description ? ' is-invalid' : ''}`}
                      rows={4}
                      value={values.description}
                      onChange={(event) => change({ description: event.target.value })}
                    />
                    <FieldError message={shownErrors.description} />
                  </div>
                )}

                <TimeFields form={form} area={area} room={room} values={values} errors={shownErrors} onChange={change} />
                <RoomFields form={form} area={area} values={values} error={shownErrors.rooms} onChange={change} />
                <ConfirmationField form={form} room={room} values={values} onChange={change} />
                <TypeField area={area} room={room} values={values} error={shownErrors.type} onChange={change} />
                <OptionFields form={form} room={room} values={values} onChange={change} />
                {area.customFields.map((field) => (
                  <CustomFieldInput
                    key={field.id}
                    field={field}
                    value={customFieldValue(field, values)}
                    error={shownErrors[`addon_${field.id}`]}
                    onChange={(value) => change({ customFields: { ...values.customFields, [field.id]: value } })}
                  />
                ))}
                {room.canAttach && (
                  <Field label={t('fichier_joint')} htmlFor="selectedfile">
                    <FilePicker file={chosenFile} onChange={setChosenFile} />
                    <small className="form-text text-muted d-block">{t('fichier_joint_aide')}</small>
                  </Field>
                )}
              </div>
              <div className="card-footer text-muted">
                <RequiredNotice />
              </div>
            </div>
          </div>

          <RepetitionCard form={form} area={area} room={room} values={values} errors={shownErrors} onChange={change} />

          <div id="fixe">
            <Availability
              isPending={availability.isPending || save.isPending}
              isFree={availability.isFree && !save.isError}
              error={save.error ?? availability.error}
              onOverride={saveConflicts?.canOverride ? (conflicts) => save.mutate({ ...savePayload(form, values), conflicts }) : undefined}
              canSkip={values.repetition !== null}
            />
            <button type="button" className="btn btn-secondary" onClick={onCancel}>
              <i className="fa-solid fa-xmark me-1" aria-hidden="true" /> {t('cancel')}
            </button>{' '}
            <button type="submit" className="btn btn-primary" disabled={save.isPending}>
              <i className="fa-solid fa-floppy-disk me-1" aria-hidden="true" /> {t('save')}
            </button>
          </div>
        </div>
      </form>
    </>
  );
}

/** L'astérisque de la phrase traduite prend la couleur de ceux des champs. */
function RequiredNotice() {
  const [before, after] = useI18n().t('required').split('*');
  return (
    <>
      {before}
      <span className="text-danger">*</span>
      {after}
    </>
  );
}
