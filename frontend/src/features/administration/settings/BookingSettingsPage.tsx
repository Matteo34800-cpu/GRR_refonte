import { useState } from 'react';

import { ApiError } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import { Html } from '../../../shared/ui/Html';
import { HtmlEditor } from '../../../shared/ui/html-editor/HtmlEditor';
import type { Account } from '../../account/api';
import { LIST_TYPES } from '../../account/preferences';
import { Card } from '../form/Card';
import { ConfirmationDialog } from '../form/ConfirmationDialog';
import { FormRow, NumberField, RadioChoices, Select, SelectField, Switch, TextField, useLevelChoices } from '../form/fields';
import { PlaceFields } from '../form/PlaceFields';
import { AUDIENCES, BOOKING_LABELS, INFORMATION, type BookingValues, type InformationSetting } from './bookingSettings';
import { DisplayTable } from './DisplayTable';
import { SettingsLayout } from './SettingsLayout';
import { SyncButton } from './SyncButton';
import { useSettingsForm, type SettingsForm } from './useSettingsForm';

interface Context extends Pick<Account, 'sites' | 'areas'> {
  bookingTypes: { id: number; letter: string; name: string }[];
}

interface CardProps {
  form: SettingsForm<BookingValues, Context>;
}

const HALF: [number, number] = [6, 6];
const NARROW: [number, number] = [8, 4];

export function BookingSettingsPage() {
  const { t } = useI18n();
  const [lostBookings, setLostBookings] = useState(0);
  const form = useSettingsForm<BookingValues, Context>('admin_page_reservation', BOOKING_LABELS, {
    onError: (error) => {
      const lost = error instanceof ApiError && error.status === 409 ? (error.details as { lostBookings: number }).lostBookings : 0;
      setLostBookings(lost);
      return lost > 0;
    },
  });
  return (
    <SettingsLayout form={form}>
      <div className="row">
        <div className="col-lg-6">
          <AccessCard form={form} />
          <FeaturesCard form={form} />
          <PerformanceCard form={form} />
        </div>
        <div className="col-lg-6">
          <DefaultsCard form={form} />
          <PlanningCard form={form} />
          <InformationCard form={form} />
          <BookingFormCard form={form} />
        </div>
      </div>
      {lostBookings > 0 && (
        <ConfirmationDialog title={t('admin_confirm_change_date_bookings')} onConfirm={() => form.save({ deletesOutsideBookings: true })} onClose={() => setLostBookings(0)}>
          <p>{t('msg_del_bookings')}</p>
          <span className="badge badge-danger">{lostBookings}</span> {t('admin_change_date_bookings_nb')}
        </ConfirmationDialog>
      )}
    </SettingsLayout>
  );
}

function AccessCard({ form: { field, bind, context } }: CardProps) {
  const { t } = useI18n();
  const firstDay = field('firstDay');
  const lastDay = bind('lastDay');
  const hasSites = context.sites !== null;
  const allLevels = useLevelChoices(undefined, { hasSites });
  const managerLevels = useLevelChoices([3, 4, 5, 6], { hasSites });
  return (
    <Card title={t('admin_config2')} icon="lock">
      <div className="form-group">
        <label htmlFor={firstDay.id}>{firstDay.label}</label>
        <div className="input-group">
          <div className="input-group-prepend">
            <span className="input-group-text">
              <i className="far fa-calendar-alt" />
            </span>
          </div>
          <input type="date" id={firstDay.id} className="form-control" required value={firstDay.value} onChange={(event) => firstDay.onChange(event.target.value)} />
          <input
            type="date"
            className="form-control"
            aria-label={`${firstDay.label} : ${t('through')}`}
            required
            min={firstDay.value}
            value={lastDay.value}
            onChange={(event) => lastDay.onChange(event.target.value)}
          />
        </div>
        <small className="form-text text-muted">{t('begin_bookings_explain')}</small>
      </div>
      <hr />
      <SelectField isLight columns={HALF} choices={allLevels} {...field('visu_fiche_description')} />
      <SelectField isLight columns={HALF} choices={allLevels} {...field('acces_fiche_reservation')} />
      <SelectField isLight columns={HALF} choices={managerLevels} {...field('acces_config')} />
      <hr />
      <h5>{t('allow_user_delete_after_beginning_msg')}</h5>
      <RadioChoices {...field('allow_user_delete_after_begin')} choices={[0, 1, 2].map((choice) => [choice, t(`allow_user_delete_after_beginning${choice}`)])} />
      <div className="mt-3">
        <RadioChoices {...field('allow_gestionnaire_modify_del')} choices={[0, 1].map((choice) => [choice, t(`allow_gestionnaire_modify_del${choice}`)])} />
      </div>
      <hr />
      <h5>{t('admin_page_reservation_quotas')}</h5>
      <NumberField isLight columns={NARROW} min={-1} {...field('UserAllRoomsMaxBooking')} />
    </Card>
  );
}

function FeaturesCard({ form: { field, values, context } }: CardProps) {
  const { t } = useI18n();
  const type = field('demande_resa_type');
  return (
    <Card title={t('admin_config7')} icon="cogs">
      <Switch isStrong {...field('select_date_directe')} />
      <Switch isStrong {...field('periodicite')} />
      {values.periodicite && (
        <div className="ml-4">
          <Switch isStrong {...field('periodicite_hors_feries')} />
          <Switch isStrong {...field('periodicite_hors_vacances')} />
        </div>
      )}
      <Switch isStrong {...field('show_courrier')} />
      <Switch isStrong {...field('fct_echange_resa')} />
      <Switch isStrong {...field('fct_drag_drop')} />
      <Switch isStrong className="custom-switch-on-warning" {...field('jours_cycles_actif')} />
      <hr />
      <h5>{t('display_mail_etat_destinataire')}</h5>
      <p>{t('display_mail_etat_destinataire_1')}</p>
      <RadioChoices {...field('mail_etat_destinataire')} choices={[0, 1, 2].map((choice) => [choice, t(`display_mail_etat_destinataire_${choice + 2}`)])} />
      {values.mail_etat_destinataire !== 0 && (
        <div className="mt-3">
          <TextField isLight columns={HALF} {...field('mail_destinataire')} />
          <Switch isStrong {...field('mail_user_destinataire')} />
          <Switch isStrong {...field('mail_contact_resa_captcha')} />
          <FormRow isLight columns={HALF} id={type.id} label={type.label}>
            <Select
              {...type}
              choices={[[0, t('admin_page_reservation_demande_type_domaine')], ...context.bookingTypes.map(({ id, letter, name }) => [id, `${letter} - ${name}`] as const)]}
            />
            <small className="form-text text-muted">{t('admin_page_reservation_demande_type_aide')}</small>
          </FormRow>
          <strong>{t('admin_page_reservation_texte_formulaire')}</strong>
          <HtmlEditor {...field('introductionHtml')} />
        </div>
      )}
    </Card>
  );
}

function PerformanceCard({ form: { field } }: CardProps) {
  const { t } = useI18n();
  return (
    <Card title={t('admin_page_reservation_performance')} icon="tachometer-alt">
      <p className="text-muted small">
        <i className="fas fa-info-circle text-info" /> {t('admin_page_reservation_calcul_explain')}
      </p>
      <Switch isStrong {...field('calcul_plus_semaine_all')} />
      <Switch isStrong {...field('calcul_plus_mois')} />
      <Switch isStrong {...field('calcul_plus_mois2_all')} />
    </Card>
  );
}

function DefaultsCard({ form: { field, values, change, context } }: CardProps) {
  const { t } = useI18n();
  const listType = field('area_list_format');
  return (
    <Card title={t('admin_config6')} icon="brush">
      <h5>{t('default_parameter_values_title')}</h5>
      <p className="text-muted">{t('explain_default_parameter')}</p>
      <FormRow isLight columns={HALF} id={listType.id} label={listType.label}>
        <div className="input-group">
          <Select {...listType} choices={Object.entries(LIST_TYPES).map(([type, label]) => [type, t(label)])} />
          <div className="input-group-append">
            <SyncButton preference="list-type" question={t('admin_page_reservation_sync_affichage')} />
          </div>
        </div>
      </FormRow>
      <hr />
      <PlaceFields
        sites={context.sites}
        areas={context.areas}
        columns={HALF}
        value={{ site: values.default_site, area: values.default_area, room: values.default_room }}
        onChange={({ site = values.default_site, area = values.default_area, room = values.default_room }) => change({ default_site: site, default_area: area, default_room: room })}
      />
      <div className="text-right">
        <SyncButton preference="places" question={t('admin_page_reservation_sync_defaut')} className="btn-sm">
          {t('admin_page_reservation_synchronisation')}
        </SyncButton>
      </div>
      <hr />
      <SelectField isLight columns={HALF} choices={[0, 1, 2].map((choice) => [choice, t(`display_menu_${choice + 2}`)])} {...field('menu_gauche')} />
    </Card>
  );
}

function PlanningCard({ form: { field } }: CardProps) {
  const { t } = useI18n();
  const hidden = (['legend', 'legend_icones', 'imprimante'] as const).map((name) => ({ ...field(name), isInverted: true }));
  const shown = (['pdf', 'show_feries', 'show_holidays'] as const).map(field);
  return (
    <Card title={t('admin_page_reservation_plannings_divers')} icon="calendar-week">
      <DisplayTable choices={[...hidden, ...shown]} />
      <hr />
      <SelectField isLight columns={NARROW} choices={[0, 1, 2, 3, 4, 5, 6].map((count) => [count, String(count)])} {...field('nb_calendar')} />
      <h6>{t('max_resa_affiche')}</h6>
      <NumberField isLight columns={NARROW} min={1} {...field('max_resa_affiche')} />
    </Card>
  );
}

function InformationCard({ form: { field, bind, context } }: CardProps) {
  const { t } = useI18n();
  const levels = useLevelChoices(undefined, { hasSites: context.sites !== null });
  const places = [t('afficher_non'), t('afficher_oui'), t('afficher_popup')].map((name, place) => [place, name] as const);
  return (
    <div className="card card-primary card-outline">
      <div className="card-header">
        <h3 className="card-title">
          <i className="fas fa-eye" /> {t('display_planning_resa')}
        </h3>
      </div>
      <div className="card-body table-responsive p-0">
        <table className="table table-sm mb-0">
          <thead>
            <tr>
              <th />
              {AUDIENCES.map(({ id, label }) => (
                <th key={id}>{t(label)}</th>
              ))}
            </tr>
          </thead>
          <tbody>
            {INFORMATION.map((information) => (
              <tr key={information.id}>
                <th className="font-weight-normal">{t(information.label)}</th>
                {AUDIENCES.map((audience) => {
                  const name: InformationSetting = `display_${information.id}_${audience.id}`;
                  // Une personne connectée voit toujours les horaires
                  const canHide = information.id !== 'horaires' || !audience.isSignedIn;
                  return (
                    <td key={audience.id}>
                      <Select aria-label={`${t(information.label)} - ${t(audience.label)}`} className="form-control form-control-sm" choices={canHide ? places : places.slice(1)} {...bind(name)} />
                    </td>
                  );
                })}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
      <div className="card-body border-top">
        <Switch isStrong {...field('pview_new_windows')} />
        <Switch isStrong {...field('display_level_view_entry')} />
        <Switch isStrong {...field('javascript_info_disabled')} />
        <hr />
        <h6>{t('display_level_email_msg1')}</h6>
        <Html as="p" className="text-muted" html={t('display_level_email_msg2')} />
        <SelectField isLight columns={HALF} choices={levels} {...field('display_level_email')} />
      </div>
    </div>
  );
}

function BookingFormCard({ form: { field } }: CardProps) {
  const { t } = useI18n();
  return (
    <Card title={t('formulaire_reservation')} icon="edit">
      <NumberField isLight columns={NARROW} min={1} {...field('longueur_liste_ressources_max')} />
      <hr />
      <h6>{t('admin_page_reservation_layout')}</h6>
      <RadioChoices
        {...field('form_layout_centered')}
        choices={[
          [0, t('admin_page_reservation_layout_standard')],
          [1, t('admin_page_reservation_layout_centre')],
        ]}
      />
      <p className="text-muted small mt-2 mb-0">
        <i className="fas fa-info-circle" /> {t('admin_page_reservation_layout_explain')}
      </p>
    </Card>
  );
}
