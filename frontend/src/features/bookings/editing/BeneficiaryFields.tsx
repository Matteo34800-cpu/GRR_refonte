import { useI18n } from '../../../shared/i18n/i18n';
import { SearchableSelect } from '../../../shared/ui/SearchableSelect';
import type { AreaOptions, BookingFormData, BookingValues, RoomOption } from './api';
import { forgetDefault, saveDefault } from './defaults';
import { Checkbox, Field } from './Field';

const EXTERNAL = '';

interface Props {
  form: BookingFormData;
  area: AreaOptions;
  room: RoomOption;
  values: BookingValues;
  error: string | undefined;
  onChange: (changes: Partial<BookingValues>) => void;
}

/** Pour qui est la réservation : une personne qui a un compte, ou quelqu'un d'extérieur. */
export function BeneficiaryFields({ form, area, room, values, error, onChange }: Props) {
  const { t } = useI18n();
  const { externalBeneficiary: external } = values;
  // Dans certains domaines, le titre proposé est le nom du bénéficiaire
  const titled = (name: string) => (area.title === 'beneficiaryName' ? { title: name } : {});

  function choose(login: string) {
    forgetDefault('beneficiary');
    if (login === EXTERNAL) {
      onChange({ externalBeneficiary: { name: '', email: '' }, ...titled('') });
    } else {
      onChange({ beneficiary: login, externalBeneficiary: null, ...titled(form.people.find((person) => person.login === login)?.name ?? '') });
    }
  }

  return (
    <>
      {room.canNotify && (
        <div className="alert alert-info">
          <Checkbox
            id="envoyer_notif"
            label={<b>Notifier le bénéficiaire</b>}
            checked={values.notifiesBeneficiary}
            onChange={(notifiesBeneficiary) => onChange({ notifiesBeneficiary })}
          />
        </div>
      )}
      {room.canChooseBeneficiary && (
        <Field label={t('reservation_au_nom_de')} htmlFor="beneficiaire">
          <SearchableSelect
            id="beneficiaire"
            label={t('reservation_au_nom_de')}
            options={[{ value: EXTERNAL, label: t('personne_exterieure') }, ...form.people.map(({ login, name }) => ({ value: login, label: name }))]}
            value={external ? EXTERNAL : (values.beneficiary ?? EXTERNAL)}
            onChange={choose}
          />
          {!external && values.beneficiary && (
            <button type="button" className="btn btn-primary btn-sm" onClick={() => saveDefault('beneficiary', values.beneficiary!)}>
              {t('definir_par_defaut')}
            </button>
          )}
        </Field>
      )}
      {room.canChooseBeneficiary && external && (
        <Field error={error}>
          <div className="input-group w-auto">
            <span className="input-group-text">
              <i className="fa-regular fa-user" aria-hidden="true" />
            </span>
            <input
              id="benef_ext_nom"
              className={`form-control${error ? ' is-invalid' : ''}`}
              value={external.name}
              placeholder={t('nom_beneficiaire')}
              aria-label={t('nom_beneficiaire')}
              onChange={(event) => onChange({ externalBeneficiary: { ...external, name: event.target.value }, ...titled(event.target.value) })}
            />
          </div>
          {form.asksExternalEmail && (
            <div className="input-group w-auto">
              <span className="input-group-text">
                <i className="fa-solid fa-envelope" aria-hidden="true" />
              </span>
              <input
                className="form-control"
                type="email"
                value={external.email}
                placeholder={t('email_beneficiaire')}
                aria-label={t('email_beneficiaire')}
                onChange={(event) => onChange({ externalBeneficiary: { ...external, email: event.target.value } })}
              />
            </div>
          )}
        </Field>
      )}
      {form.creator !== null && (
        <Field label={t('created_by')} htmlFor="createur">
          <input id="createur" className="form-control" disabled value={form.creator} />
        </Field>
      )}
    </>
  );
}
