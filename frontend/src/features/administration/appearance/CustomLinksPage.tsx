import { useSuspenseQuery } from '@tanstack/react-query';
import { useState, type FormEvent } from 'react';

import { api } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import { DeletionDialog } from '../form/DeletionDialog';
import { Select } from '../form/fields';
import { useForm, type Form } from '../form/useForm';
import { useSave } from '../form/useSave';

interface LinkDetails {
  title: string;
  url: string;
  /** Statut à partir duquel le lien est montré. */
  minimumStatus: string;
  opensNewTab: boolean;
  order: number;
}

interface CustomLink extends LinkDetails {
  id: string;
}

interface Place {
  place: number;
  statuses: string[];
  links: CustomLink[];
}

const PLACE_TITLES: Record<number, string> = { 1: 'admin_page_menu', 2: 'admin_page_login' };
const STATUS_NAMES: Record<string, string> = {
  nc: 'statut_non_connecte',
  visiteur: 'statut_visitor',
  utilisateur: 'statut_user',
  gestionnaire_utilisateur: 'statut_user_administrator',
  administrateur: 'statut_administrator',
};
const MAX_LENGTH = 255;

/** Liens du menu en haut à droite et de la page de connexion. */
export function CustomLinksPage() {
  const { data } = useSuspenseQuery({ queryKey: ['admin', 'links'], queryFn: () => api.get<Place[]>('/admin/links') });
  return data.map((place) => <PlaceCard key={place.place} place={place} />);
}

function PlaceCard({ place: { place, statuses, links } }: { place: Place }) {
  const { t } = useI18n();
  const title = t(PLACE_TITLES[place] ?? '');
  return (
    <section className="card card-primary card-outline" aria-label={title}>
      <div className="card-header">
        <h3 className="card-title">{title}</h3>
      </div>
      <div className="card-body table-responsive p-0">
        <table className="table table-striped align-middle mb-0">
          <thead>
            <tr>
              <th>{t('fieldname')}</th>
              <th>{t('statut')}</th>
              <th>{t('link')}</th>
              <th className="text-center">{t('admin_page_nouvel_onglet')}</th>
              <th>{t('order_display')}</th>
              <th>{t('action')}</th>
            </tr>
          </thead>
          <tbody>
            <NewLinkRow place={place} statuses={statuses} />
            {links.map((link) => (
              <LinkRow key={link.id} link={link} statuses={statuses} />
            ))}
          </tbody>
        </table>
      </div>
    </section>
  );
}

function NewLinkRow({ place, statuses }: { place: number; statuses: string[] }) {
  const { t } = useI18n();
  const blank: LinkDetails = { title: '', url: '', minimumStatus: statuses[1] ?? statuses[0] ?? '', opensNewTab: true, order: 0 };
  const form = useForm(blank);
  const id = `page-ajout-${place}`;
  const add = useSave(
    () => api.post('/admin/links', { place, ...form.values }),
    () => form.change(blank),
  );
  return (
    <tr>
      <LinkInputs id={id} form={form} statuses={statuses} />
      <td className="text-nowrap">
        <form id={id} onSubmit={submitting(add.mutate)}>
          <button type="submit" className="btn bg-green" disabled={add.isPending}>
            <i className="icon fa fa-plus" /> {t('add')}
          </button>
        </form>
      </td>
    </tr>
  );
}

function LinkRow({ link: { id, ...details }, statuses }: { link: CustomLink; statuses: string[] }) {
  const { t } = useI18n();
  const form = useForm<LinkDetails>(details);
  const [isDeleting, setIsDeleting] = useState(false);
  const save = useSave(() => api.put(`/admin/links/${id}`, form.values));
  const remove = useSave(() => api.delete(`/admin/links/${id}`));
  return (
    <tr>
      <LinkInputs id={`page-${id}`} form={form} statuses={statuses} />
      <td className="text-nowrap">
        <form id={`page-${id}`} onSubmit={submitting(save.mutate)}>
          <button type="submit" className="btn btn-info btn-md mr-3" title={t('save')} disabled={save.isPending}>
            <i className="icon fa fa-check" />
          </button>
          <button type="button" className="btn btn-danger btn-md" title={t('delete')} onClick={() => setIsDeleting(true)}>
            <i className="icon fa fa-trash" />
          </button>
        </form>
        {isDeleting && <DeletionDialog name={details.title} onConfirm={() => remove.mutate()} onClose={() => setIsDeleting(false)} />}
      </td>
    </tr>
  );
}

/** Le formulaire tient dans la dernière cellule : les champs s'y rattachent par « form ». */
function LinkInputs({ id, form: { values, change, bind }, statuses }: { id: string; form: Form<LinkDetails>; statuses: string[] }) {
  const { t } = useI18n();
  return (
    <>
      <td>
        <input type="text" form={id} className="form-control" aria-label={t('fieldname')} maxLength={MAX_LENGTH} required value={values.title} onChange={(event) => change({ title: event.target.value })} />
      </td>
      <td>
        <Select aria-label={t('statut')} choices={statuses.map((status) => [status, t(STATUS_NAMES[status] ?? status)] as const)} {...bind('minimumStatus')} />
      </td>
      <td>
        <input type="text" form={id} className="form-control" aria-label={t('link')} maxLength={MAX_LENGTH} required value={values.url} onChange={(event) => change({ url: event.target.value })} />
      </td>
      <td className="text-center">
        <input type="checkbox" form={id} aria-label={t('admin_page_nouvel_onglet')} checked={values.opensNewTab} onChange={(event) => change({ opensNewTab: event.target.checked })} />
      </td>
      <td>
        <input type="number" form={id} className="form-control" aria-label={t('order_display')} value={values.order} onChange={(event) => change({ order: Number(event.target.value) })} />
      </td>
    </>
  );
}

const submitting = (send: () => void) => (event: FormEvent) => {
  event.preventDefault();
  send();
};
