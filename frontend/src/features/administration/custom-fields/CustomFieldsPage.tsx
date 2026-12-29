import { useState, type FormEvent } from 'react';

import { api } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import { DeletionDialog } from '../form/DeletionDialog';
import { Checkbox, Select, type Choices } from '../form/fields';
import { useForm, type Form } from '../form/useForm';
import { useSave } from '../form/useSave';
import { useCustomFields, type AreaFields, type CustomFieldDetails, type CustomFieldType } from './api';

const BLANK: CustomFieldDetails = {
  name: '', type: 'text', choices: '', isRequired: false, isShownInPlanning: false, isShownInMails: false, isConfidential: false, notifiedEmails: '',
};
const NAME_LENGTH = 55;

export function CustomFieldsPage() {
  const { t } = useI18n();
  const areas = useCustomFields();
  return (
    <>
      <div className="callout callout-info">
        <p>{t('explication_champs_additionnels')}</p>
      </div>
      <AddCard areas={areas} />
      {areas.map((area) => (
        <AreaCard key={area.id} area={area} />
      ))}
      <p className="text-muted small mb-1">
        <sup>(1)</sup> {t('cas_fonctionnalite_mail_actif')}
      </p>
      <p className="text-muted small">
        <sup>(2)</sup> {t('envoie_mail_spec_exp')}
      </p>
    </>
  );
}

function AddCard({ areas }: { areas: AreaFields[] }) {
  const { t } = useI18n();
  const [areaId, setAreaId] = useState(areas[0]?.id ?? 0);
  const form = useForm(BLANK);
  const { values, change } = form;
  const add = useSave(
    () => api.post('/admin/custom-fields', { ...values, areaId }),
    () => change(BLANK),
  );

  function submit(event: FormEvent) {
    event.preventDefault();
    add.mutate();
  }

  return (
    <form className="card card-success card-outline" onSubmit={submit}>
      <div className="card-header">
        <h3 className="card-title">
          <i className="fa fa-plus" /> {t('admin_overload_ajout')}
        </h3>
      </div>
      <div className="card-body">
        <div className="form-row">
          <div className="form-group col-md-4">
            <label htmlFor="champ-ajout-domaine">{t('match_area')}</label>
            <Select id="champ-ajout-domaine" choices={areas.map(({ id, name }) => [id, name] as const)} value={areaId} onChange={setAreaId} />
          </div>
          <div className="form-group col-md-4">
            <label htmlFor="champ-ajout-nom">{t('fieldname')}</label>
            <input type="text" id="champ-ajout-nom" className="form-control" maxLength={NAME_LENGTH} required value={values.name} onChange={(event) => change({ name: event.target.value })} />
          </div>
          <div className="form-group col-md-4">
            <label htmlFor="champ-ajout-type">{t('fieldtype')}</label>
            <TypeInput id="champ-ajout-type" form={form} />
          </div>
        </div>
        <div className="form-row">
          <div className="form-group col-md-4">
            <Options id="champ-ajout" form={form} />
          </div>
          <div className="form-group col-md-8">
            <label htmlFor="champ-ajout-mail">
              {t('envoie_mail_specifique')} <sup>(1)(2)</sup>
            </label>
            <input type="text" id="champ-ajout-mail" className="form-control" value={values.notifiedEmails} onChange={(event) => change({ notifiedEmails: event.target.value })} />
          </div>
        </div>
      </div>
      <div className="card-footer text-center">
        <button type="submit" className="btn bg-green" disabled={add.isPending}>
          <i className="icon fa fa-plus" /> {t('add')}
        </button>
      </div>
    </form>
  );
}

function AreaCard({ area }: { area: AreaFields }) {
  const { t } = useI18n();
  const [isOpen, setIsOpen] = useState(true);
  const title = `${t('match_area')} : ${area.name}`;
  return (
    <section className="card card-primary card-outline" aria-label={title}>
      <div className="card-header">
        <h3 className="card-title">
          {title} <span className="badge badge-secondary ml-1">{area.fields.length}</span>
        </h3>
        <div className="card-tools">
          <button type="button" className="btn btn-tool" aria-label={title} aria-expanded={isOpen} onClick={() => setIsOpen(!isOpen)}>
            <i className={`fas fa-${isOpen ? 'minus' : 'plus'}`} />
          </button>
        </div>
      </div>
      {isOpen && area.fields.length === 0 && <div className="card-body text-muted">{t('admin_overload_aucun')}</div>}
      {isOpen && area.fields.length > 0 && (
        <div className="card-body table-responsive p-0">
          <table className="table table-striped mb-0">
            <thead>
              <tr>
                <th style={{ width: '20%' }}>{t('fieldname')}</th>
                <th style={{ width: '25%' }}>{t('fieldtype')}</th>
                <th>{t('admin_overload_options')}</th>
                <th style={{ width: '20%' }}>
                  {t('envoie_mail_specifique')} <sup>(1)(2)</sup>
                </th>
                <th className="text-right">{t('action')}</th>
              </tr>
            </thead>
            <tbody>
              {area.fields.map((field) => (
                <FieldRow key={field.id} field={field} />
              ))}
            </tbody>
          </table>
        </div>
      )}
    </section>
  );
}

/** Un champ se modifie sur place. Le formulaire tient dans une cellule : les autres s'y rattachent par « form ». */
function FieldRow({ field }: { field: AreaFields['fields'][number] }) {
  const { t } = useI18n();
  const form = useForm<CustomFieldDetails>(field);
  const { values, change } = form;
  const [isDeleting, setIsDeleting] = useState(false);
  const id = `champ-${field.id}`;
  const save = useSave(() => api.put(`/admin/custom-fields/${field.id}`, values));
  const remove = useSave(() => api.delete(`/admin/custom-fields/${field.id}`));

  function submit(event: FormEvent) {
    event.preventDefault();
    save.mutate();
  }

  return (
    <tr>
      <td>
        <input type="text" form={id} className="form-control" aria-label={t('fieldname')} maxLength={NAME_LENGTH} required value={values.name} onChange={(event) => change({ name: event.target.value })} />
      </td>
      <td>
        <TypeInput form={form} />
      </td>
      <td className="text-nowrap">
        <Options id={id} form={form} />
      </td>
      <td>
        <input type="text" form={id} className="form-control" aria-label={t('envoie_mail_specifique')} value={values.notifiedEmails} onChange={(event) => change({ notifiedEmails: event.target.value })} />
      </td>
      <td className="text-right text-nowrap">
        <form id={id} onSubmit={submit}>
          <button type="submit" className="btn btn-primary btn-sm" title={t('save')} disabled={save.isPending}>
            <i className="icon fa fa-check" />
          </button>{' '}
          <button type="button" className="btn btn-danger btn-sm" title={t('delete')} onClick={() => setIsDeleting(true)}>
            <i className="icon fa fa-trash" />
          </button>
        </form>
        {isDeleting && <DeletionDialog name={field.name} onConfirm={() => remove.mutate()} onClose={() => setIsDeleting(false)} />}
      </td>
    </tr>
  );
}

function TypeInput({ id, form: { values, bind, change } }: { id?: string; form: Form<CustomFieldDetails> }) {
  const { t } = useI18n();
  const types: Choices<CustomFieldType> = [
    ['text', t('type_text')],
    ['numeric', t('type_numeric')],
    ['checkbox', t('type_checkbox')],
    ['textarea', t('type_area')],
    ['list', t('type_list')],
  ];
  return (
    <>
      <Select id={id} aria-label={t('fieldtype')} choices={types} {...bind('type')} />
      {(values.type === 'list' || values.type === 'checkbox') && (
        <div className="mt-2">
          <input type="text" className="form-control" aria-label={t('Liste_des_champs')} placeholder="choix1|&choix2|choix3" value={values.choices} onChange={(event) => change({ choices: event.target.value })} />
          <small className="form-text text-muted">{t('Liste_des_champs')}</small>
        </div>
      )}
    </>
  );
}

function Options({ id, form: { values, bind, change } }: { id: string; form: Form<CustomFieldDetails> }) {
  const { t } = useI18n();
  return (
    <>
      <Checkbox id={`${id}-obligatoire`} label={t('champ_obligatoire')} {...bind('isRequired')} />
      <Checkbox id={`${id}-affichage`} label={t('affiche_dans_les_vues')} isDisabled={values.isConfidential} {...bind('isShownInPlanning')} />
      <Checkbox id={`${id}-overload_mail`} label={t('affiche_dans_les_mails')} isDisabled={values.isConfidential} {...bind('isShownInMails')} />
      <Checkbox
        id={`${id}-confidentiel`}
        label={t('champ_confidentiel')}
        value={values.isConfidential}
        onChange={(isConfidential) => change(isConfidential ? { isConfidential, isShownInPlanning: false, isShownInMails: false } : { isConfidential })}
      />
    </>
  );
}
