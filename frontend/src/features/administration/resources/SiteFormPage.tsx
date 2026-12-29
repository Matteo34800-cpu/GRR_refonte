import type { FormEvent } from 'react';
import { Link, useNavigate } from 'react-router';

import { api } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import { Checkbox, FormRow, TextField } from '../form/fields';
import { useForm } from '../form/useForm';
import { useSave } from '../form/useSave';
import { adminUrl } from '../menu';
import { Subtitle } from '../Subtitle';
import { useSite, type SiteDetails } from './api';

const BLANK: SiteDetails = { code: '', name: '', isRestricted: false, address1: '', address2: '', address3: '', postalCode: '', city: '', country: '', phone: '', fax: '' };

export const NewSitePage = () => <SiteForm isNew details={BLANK} send={(site) => api.post('/admin/sites', site)} />;
export const SitePage = ({ id }: { id: number }) => <SiteForm details={useSite(id)} send={(site) => api.put(`/admin/sites/${id}`, site)} />;

function SiteForm({ details, isNew = false, send }: { details: SiteDetails; isNew?: boolean; send: (site: SiteDetails) => Promise<unknown> }) {
  const { t } = useI18n();
  const navigate = useNavigate();
  const { values, bind } = useForm(details);
  const save = useSave(send, () => navigate(adminUrl('admin_site')));

  function submit(event: FormEvent) {
    event.preventDefault();
    save.mutate(values);
  }

  return (
    <form className="card" onSubmit={submit}>
      <Subtitle>{t(isNew ? 'addsite' : 'modifier_site')}</Subtitle>
      <div className="card-header">
        <p>{t('required')}</p>
      </div>
      <div className="card-body">
        <TextField id="p_sitecode" label={t('site_code')} required maxLength={10} className="text-uppercase" {...bind('code')} />
        <FormRow id="p_access" label={t('site_access')}>
          <Checkbox id="p_access" label="" {...bind('isRestricted')} />
        </FormRow>
        <TextField id="p_sitename" label={t('site_name')} required maxLength={50} {...bind('name')} />
        <TextField id="p_adresse_ligne1" label={t('site_adresse_ligne1')} maxLength={38} {...bind('address1')} />
        <TextField id="p_adresse_ligne2" label={t('site_adresse_ligne2')} maxLength={38} {...bind('address2')} />
        <TextField id="p_adresse_ligne3" label={t('site_adresse_ligne3')} maxLength={38} {...bind('address3')} />
        <TextField id="p_cp" label={t('site_cp')} maxLength={5} {...bind('postalCode')} />
        <TextField id="p_ville" label={t('site_ville')} maxLength={50} {...bind('city')} />
        <TextField id="p_pays" label={t('site_pays')} maxLength={50} {...bind('country')} />
        <TextField id="p_tel" label={t('site_tel')} maxLength={25} {...bind('phone')} />
        <TextField id="p_fax" label={t('site_fax')} maxLength={25} {...bind('fax')} />
      </div>
      <div className="card-footer">
        <Link to={adminUrl('admin_site')} className="btn btn-default btn-md">
          <i className="fas fa-circle-left" /> {t('back')}
        </Link>
        <button type="submit" disabled={save.isPending} className="btn btn-success btn-md float-right">
          <i className="fas fa-save" /> {t('save')}
        </button>
      </div>
    </form>
  );
}
