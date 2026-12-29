import type { FormEvent } from 'react';
import { useNavigate } from 'react-router';

import { api } from '../../../shared/api/client';
import { dayName } from '../../../shared/date';
import { useI18n } from '../../../shared/i18n/i18n';
import { Html } from '../../../shared/ui/Html';
import { Card } from '../form/Card';
import { FormRow, NumberField, RadioChoices, SelectField, Switch, TextField, useLevelChoices } from '../form/fields';
import { FloatingButtons } from '../form/FloatingButtons';
import { useForm, type Form } from '../form/useForm';
import { useSave } from '../form/useSave';
import { adminUrl } from '../menu';
import { Subtitle } from '../Subtitle';
import { usePageParams } from '../usePageParams';
import { useAreaForm, type AreaDetails, type AreaForm as AreaFormData } from './api';

type AreaValues = Form<AreaDetails & { siteId: number | null }>;

const MAX_PERIODS = 50;
const DAYS = [0, 1, 2, 3, 4, 5, 6];
const HOURS = Array.from({ length: 24 }, (_, hour) => [hour, String(hour)] as const);
const DUPLICATE = 2;

/** « p_action » : 1 pour créer un domaine, 2 pour en dupliquer un, 3 pour le modifier. */
export function AreaFormPage() {
  const { t } = useI18n();
  const { p_action: action, p_id_area: id, p_id_site: siteId } = usePageParams('p_action', 'p_id_area', 'p_id_site');
  const form = useAreaForm(id ? String(id) : `new${siteId ? `?site=${siteId}` : ''}`);
  const editedId = action === DUPLICATE ? null : id;
  return (
    <>
      <Subtitle>{t(!id ? 'addarea' : editedId ? 'editarea' : 'duplique_domaine')}</Subtitle>
      <AreaForm id={editedId} form={form} />
    </>
  );
}

function AreaForm({ id, form }: { id: number | null; form: AreaFormData }) {
  const { t } = useI18n();
  const navigate = useNavigate();
  const { details, sites } = form;
  // Dix créneaux sont proposés tant qu'aucun n'est défini
  const area = useForm({ ...details, siteId: form.siteId, periods: details.periods.length > 0 ? details.periods : Array.from({ length: 10 }, () => '') });
  const { values, bind } = area;
  const save = useSave(
    () => (id ? api.put<undefined>(`/admin/areas/${id}`, values) : api.post<{ id: number }>('/admin/areas', values)),
    (created) => created && navigate(`${adminUrl('admin_edit_domaine')}&p_action=3&p_id_area=${created.id}`, { replace: true }),
  );

  function submit(event: FormEvent) {
    event.preventDefault();
    save.mutate();
  }

  return (
    <form className="row" onSubmit={submit}>
      <div className="col-xl-6 col-12">
        <Card title={t('miscellaneous')} icon="newspaper" className="">
          {sites && <SelectField id="p_id_site" label={t('site')} {...bind('siteId')} choices={[[null, t('choose_a_site')], ...sites.map((site) => [site.id, site.name] as const)]} />}
          <TextField id="p_area_name" label={t('name')} required maxLength={30} {...bind('name')} />
          <NumberField id="p_area_order" label={t('order_display')} min={0} {...bind('position')} />
          <Switch id="p_access" label={t('access')} {...bind('isRestricted')} />
        </Card>
        <ScheduleCard area={area} hadPeriods={details.usesPeriods} isNew={id === null} />
      </div>
      <div className="col-xl-6 col-12">
        <FeaturesCard area={area} />
        <AdvancedCard area={area} />
      </div>
      <FloatingButtons backUrl={`${adminUrl('admin_room')}${values.siteId ? `&p_id_site=${values.siteId}` : ''}`} isSaving={save.isPending} />
    </form>
  );
}

function ScheduleCard({ area, hadPeriods, isNew }: { area: AreaValues; hadPeriods: boolean; isNew: boolean }) {
  const { t, locale } = useI18n();
  const { values, bind, change } = area;
  const wide: [number, number] = [9, 3];
  return (
    <Card title={t('configuration_plages_horaires')} icon="clock" className="">
      <SelectField id="p_weekstarts_area" label={t('weekstarts_area')} {...bind('weekStart')} choices={DAYS.map((day) => [day, dayName(day, locale, 'weekday')])} />
      <FormRow id="p_display_day" label={t('cocher_jours_a_afficher').replace(/<br ?\/?>/g, ' ')} columns={[8, 4]}>
        <fieldset id="p_display_day" className="border-0 p-0 m-0">
          {DAYS.map((day) => (
            <label key={day} className="d-block font-weight-normal mb-0">
              <input
                type="checkbox"
                checked={values.displayedDays.includes(day)}
                onChange={(event) => change({ displayedDays: event.target.checked ? [...values.displayedDays, day] : values.displayedDays.filter((other) => other !== day) })}
              />{' '}
              {dayName(day, locale, 'weekday')}
            </label>
          ))}
        </fieldset>
      </FormRow>
      <hr />
      <h5>{t('type_de_creneaux')}</h5>
      <RadioChoices
        id="p_enable_periods"
        {...bind('usesPeriods')}
        choices={[
          [false, t('creneaux_de_reservation_temps')],
          [true, t('creneaux_de_reservation_pre_definis')],
        ]}
      />
      {!isNew && values.usesPeriods !== hadPeriods && (
        <div className="alert alert-warning mt-2" role="alert">
          {t('avertissement_change_type')}
        </div>
      )}
      <blockquote className="quote-info">
        {values.usesPeriods ? (
          <PeriodFields {...bind('periods')} />
        ) : (
          <>
            <SelectField id="p_morningstarts_area" label={t('morningstarts_area')} columns={wide} {...bind('openingHour')} choices={HOURS} />
            <SelectField id="p_eveningends_area" label={t('eveningends_area')} columns={wide} {...bind('closingHour')} choices={HOURS} />
            <NumberField id="p_eveningends_minutes_area" label={t('eveningends_minutes_area')} columns={wide} min={0} max={59} {...bind('closingMinutes')} />
            <NumberField id="p_resolution_area" label={t('resolution_area')} columns={wide} min={1} {...bind('slotSeconds')} />
            <NumberField id="p_duree_par_defaut_reservation_area" label={t('duree_par_defaut_reservation_area')} columns={wide} min={1} {...bind('defaultDuration')} />
            <FormRow id="p_twentyfourhour_format_area" label={t('twentyfourhour_format_area')} columns={[8, 4]}>
              <RadioChoices
                id="p_twentyfourhour_format_area"
                {...bind('usesTwentyFourHourFormat')}
                choices={[
                  [false, t('twentyfourhour_format_12')],
                  [true, t('twentyfourhour_format_24')],
                ]}
              />
            </FormRow>
          </>
        )}
      </blockquote>
    </Card>
  );
}

function PeriodFields({ value: periods, onChange }: { value: string[]; onChange: (periods: string[]) => void }) {
  const { t } = useI18n();
  const resize = (count: number) => {
    if (count >= 1 && count <= MAX_PERIODS) {
      onChange(Array.from({ length: count }, (_, index) => periods[index] ?? ''));
    }
  };
  return (
    <>
      <NumberField id="p_number_periodes" label={t('nombre_de_creneaux')} columns={[6, 6]} min={1} max={MAX_PERIODS} value={periods.length} onChange={resize} />
      {periods.map((period, index) => (
        <TextField
          key={index}
          id={`p_periode_${index}`}
          label={`${t('intitule_creneau')}${index + 1}${t('deux_points')}`}
          columns={[6, 6]}
          maxLength={100}
          value={period}
          onChange={(name) => onChange(periods.map((other, position) => (position === index ? name : other)))}
        />
      ))}
    </>
  );
}

function FeaturesCard({ area: { values, bind } }: { area: AreaValues }) {
  const { t } = useI18n();
  const levels = useLevelChoices([1, 2, 3, 4, 5, 6]);
  return (
    <Card title={t('admin_config7')} icon="cog" className="">
      <h5>{t('remplissage_description_breve_msg')}</h5>
      <RadioChoices id="p_description_breve" {...bind('titlePolicy')} choices={[0, 1, 2].map((policy) => [policy, t(`remplissage_description_breve${policy}`)])} />
      <hr />
      <h5>{t('remplissage_description_complete_msg')}</h5>
      <RadioChoices id="p_description_complete" {...bind('descriptionPolicy')} choices={[2, 0, 1].map((policy) => [policy, t(`remplissage_description_complete${policy}`)])} />
      <hr />
      <Switch id="p_access_file" label={<strong>{t('ajout_fichier_joint')}</strong>} {...bind('acceptsAttachments')} />
      {values.acceptsAttachments && (
        <>
          <Html as="small" html={t('ajout_fichier_joint_explain')} />
          <SelectField id="p_user_right" label={t('admin_domaine_droit_consulter_fichiers')} {...bind('minimumLevelToSeeAttachments')} choices={levels} />
          <SelectField id="p_upload_file" label={t('admin_domaine_droit_televerser_fichiers')} {...bind('minimumLevelToAttach')} choices={levels} />
        </>
      )}
    </Card>
  );
}

function AdvancedCard({ area: { values, bind } }: { area: AreaValues }) {
  const { t } = useI18n();
  const wide: [number, number] = [9, 3];
  return (
    <Card title={t('admin_domaine_fonctionnalites_avancees')} icon="exclamation" className="">
      <TextField id="p_ip_adr" label={t('ip_adr')} columns={[6, 6]} maxLength={15} {...bind('ipAddress')} />
      <Html as="small" html={t('ip_adr_explain')} />
      <hr />
      <h5>{t('admin_domaine_restrictions')}</h5>
      <p>
        <small className="text-muted">{t('noAdminRestrict')}</small>
      </p>
      <NumberField id="p_max_booking" label={t('max_booking')} columns={wide} min={-1} note="(1)" {...bind('maxBookingsPerUser')} />
      <NumberField id="p_duree_max_resa_area" label={t(values.usesPeriods ? 'duree_max_resa_area2' : 'duree_max_resa_area')} columns={wide} min={-1} {...bind('maxDuration')} />
      <NumberField id="p_duree_max_periodicite" label={t('duree_max_periodicite')} columns={wide} min={-1} note="(1)" tooltip={t('duree_max_periodicite_exemple')} {...bind('maxSeriesDays')} />
      <p className="text-muted small mb-0">
        <sup>(1)</sup> {t('delais_resa_room_exception')}
      </p>
    </Card>
  );
}
