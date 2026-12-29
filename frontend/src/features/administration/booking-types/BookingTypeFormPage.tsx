import type { FormEvent } from 'react';
import { Link, useNavigate } from 'react-router';

import { api } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import { ColorField, FormRow, NumberField, SelectField, TextField } from '../form/fields';
import { useForm } from '../form/useForm';
import { useSave } from '../form/useSave';
import { adminUrl } from '../menu';
import { Subtitle } from '../Subtitle';
import { usePageParams } from '../usePageParams';
import { useBookingTypes, type BookingTypeDetails } from './api';
import { useAvailabilityChoices } from './availability';

const BLANK: BookingTypeDetails = { name: '', letter: '', position: 0, minimumLevel: 2, backgroundColor: '#5EA69A', textColor: '#000000', iconColor: '#000000' };
const ALPHABET = Array.from({ length: 26 }, (_, index) => String.fromCharCode(65 + index));
const LETTERS = [...ALPHABET, ...ALPHABET.flatMap((first) => ALPHABET.map((second) => first + second))];

/** Modifie le type « p_id_type », ou en crée un. */
export function BookingTypeFormPage() {
  const { p_id_type: id } = usePageParams('p_id_type');
  const type = useBookingTypes().types.find((other) => other.id === id);
  return <BookingTypeForm key={type?.id ?? 'new'} id={type?.id} saved={type} />;
}

function BookingTypeForm({ id, saved }: { id?: number; saved?: BookingTypeDetails }) {
  const { t } = useI18n();
  const navigate = useNavigate();
  const { values, bind } = useForm(saved ?? BLANK);
  const availability = useAvailabilityChoices();
  const save = useSave(
    async ({ goesBack }: { goesBack: boolean }) => {
      const savedId = id ?? (await api.post<{ id: number }>('/admin/booking-types', values)).id;
      if (id) {
        await api.put(`/admin/booking-types/${id}`, values);
      }
      return goesBack ? adminUrl('admin_type') : `${adminUrl('admin_type_modify')}&p_id_type=${savedId}`;
    },
    (nextUrl) => navigate(nextUrl, { replace: !id }),
  );

  function submit(event: FormEvent) {
    event.preventDefault();
    const { submitter } = event.nativeEvent as SubmitEvent;
    save.mutate({ goesBack: submitter?.getAttribute('value') === 'back' });
  }

  return (
    <>
      <Subtitle>{t(id ? 'change' : 'add')}</Subtitle>
      <div className="callout callout-info">{t('admin_type_explications')}</div>
      <form className="card" onSubmit={submit}>
        <div className="card-body">
          <TextField id="p_type_name" label={t('type_name')} required maxLength={30} {...bind('name')} />
          <FormRow id="p_type_letter" label={`${t('type_num')} *`}>
            <select id="p_type_letter" className="form-control" required value={values.letter} onChange={(event) => bind('letter').onChange(event.target.value)}>
              <option value="">{t('choose')}</option>
              {LETTERS.map((letter) => (
                <option key={letter}>{letter}</option>
              ))}
            </select>
          </FormRow>
          <NumberField id="p_order_display" label={t('order_display')} {...bind('position')} />
          <SelectField id="p_disponible" label={t('disponible_pour')} choices={availability} {...bind('minimumLevel')} />
          {saved && <Preview id="type_color_actuel" label={t('type_color_actuel')} type={saved} />}
          <ColorField id="p_couleurhexa" label={t('type_color_fond')} columns={[4, 3]} {...bind('backgroundColor')} />
          <ColorField id="p_couleurtexte" label={t('type_color_texte')} columns={[4, 3]} {...bind('textColor')} />
          <ColorField id="p_couleuricone" label={t('type_color_icone')} columns={[4, 3]} {...bind('iconColor')} />
          <Preview id="prevision" label={t('previsualisation')} type={values} />
        </div>
        <div className="card-footer d-flex justify-content-between align-items-center">
          <Link to={adminUrl('admin_type')} className="btn btn-default btn-md">
            <i className="fas fa-circle-left" /> {t('back')}
          </Link>
          <div className="d-flex" style={{ gap: 8 }}>
            <button type="submit" disabled={save.isPending} className="btn btn-primary btn-md">
              <i className="fas fa-save" /> {t('save')}
            </button>
            <button type="submit" value="back" disabled={save.isPending} className="btn btn-primary btn-md">
              <i className="fas fa-save" /> {t('save_and_back')}
            </button>
          </div>
        </div>
      </form>
    </>
  );
}

function Preview({ id, label, type }: { id: string; label: string; type: BookingTypeDetails }) {
  return (
    <FormRow id={id} label={label}>
      <input type="text" id={id} className="form-control" style={{ backgroundColor: type.backgroundColor, color: type.textColor }} value="Texte" disabled />
    </FormRow>
  );
}
