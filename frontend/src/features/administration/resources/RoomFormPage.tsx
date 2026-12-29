import { useState, type FormEvent } from 'react';
import { useNavigate } from 'react-router';

import { api } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import { HtmlEditor } from '../../../shared/ui/html-editor/HtmlEditor';
import { ModuleContent } from '../../modules/ModuleContent';
import { Card } from '../form/Card';
import { ColorField, FormRow, NumberField, RadioChoices, SelectField, Switch, TextField, useLevelChoices } from '../form/fields';
import { FloatingButtons } from '../form/FloatingButtons';
import { useForm, type Form } from '../form/useForm';
import { useSave } from '../form/useSave';
import { adminUrl, useAdminMenu } from '../menu';
import { Subtitle } from '../Subtitle';
import { usePageParams } from '../usePageParams';
import { useRoomForm, type RoomDetails, type RoomForm as RoomFormData } from './api';
import { PicturesCard, type PictureChanges } from './PicturesCard';
import { PopupButton } from './ResourcesPage';

const DUPLICATE = 2;
const WIDE = { columns: [7, 5] as [number, number], isLight: true };

/** « p_action » : 1 pour créer une ressource dans « p_id_area », 2 pour en dupliquer une, 3 pour la modifier. */
export function RoomFormPage() {
  const { t } = useI18n();
  const { p_action: action, p_room: id, p_id_area: areaId } = usePageParams('p_action', 'p_room', 'p_id_area');
  const form = useRoomForm(id ? `rooms/${id}` : `areas/${areaId ?? 0}/rooms/new`);
  const editedId = action === DUPLICATE ? null : id;
  return (
    <>
      <Subtitle>
        {form.area.name} - {t(!id ? 'addroom' : editedId ? 'editroom' : 'duplique_ressource')}
      </Subtitle>
      <RoomForm id={editedId} form={form} />
    </>
  );
}

function RoomForm({ id, form }: { id: number | null; form: RoomFormData }) {
  const navigate = useNavigate();
  const room = useForm({ ...form.details, areaId: form.area.id });
  const [pictures, setPictures] = useState<PictureChanges>({ main: form.pictures[0] ?? '', removed: [], added: [] });
  const backUrl = useBackUrl(form.area.id);
  const save = useSave(
    async () => {
      const savedId = id ?? (await api.post<{ id: number }>(`/admin/areas/${form.area.id}/rooms`, room.values)).id;
      if (id) {
        await api.put(`/admin/rooms/${id}`, room.values);
      }
      await savePictures(savedId, pictures);
      return savedId;
    },
    (savedId) => {
      setPictures({ main: pictures.removed.includes(pictures.main) ? '' : pictures.main, removed: [], added: [] });
      return id ? undefined : navigate(`${adminUrl('admin_edit_ressource')}&p_action=3&p_room=${savedId}`, { replace: true });
    },
  );

  function submit(event: FormEvent) {
    event.preventDefault();
    save.mutate();
  }

  return (
    <form className="row" onSubmit={submit}>
      <div className="col-xl-6 col-12">
        <GeneralCard id={id} room={room} form={form} />
        <PicturesCard roomId={id} names={id ? form.pictures : []} changes={pictures} onChange={setPictures} />
      </div>
      <div className="col-xl-6 col-12">
        <BookingsCard room={room} canEditAll={form.canEditAll} />
        <FeaturesCard room={room} />
        <ColorCard room={room} />
        {id && <ModuleContent place="room-form" room={id} />}
      </div>
      <FloatingButtons backUrl={backUrl} isSaving={save.isPending} />
    </form>
  );
}

/** Un simple gestionnaire vient du planning et ne peut pas ouvrir la liste des ressources. */
function useBackUrl(areaId: number): string {
  const { pages } = useAdminMenu();
  return pages.includes('admin_room') ? `${adminUrl('admin_room')}&p_id_area=${areaId}` : `/jour?area=${areaId}`;
}

async function savePictures(roomId: number, { main, removed, added }: PictureChanges) {
  if (main || removed.length > 0) {
    await api.put(`/admin/rooms/${roomId}/pictures`, { main, removed });
  }
  for (const file of added) {
    const body = new FormData();
    body.append('file', file);
    await api.post(`/admin/rooms/${roomId}/pictures`, body);
  }
}

type RoomValues = Form<RoomDetails & { areaId: number }>;

function GeneralCard({ id, room: { values, bind }, form }: { id: number | null; room: RoomValues; form: RoomFormData }) {
  const { t } = useI18n();
  const levels = useLevelChoices(undefined, { hasSites: form.hasSites });
  return (
    <Card title={t('miscellaneous')} icon="newspaper">
      {form.canEditAll ? <TextField id="p_room_name" label={t('name')} maxLength={60} {...bind('name')} /> : <FixedValue label={t('name')} value={values.name} columns={[4, 8]} />}
      <TextField id="p_description" label={t('description')} maxLength={60} {...bind('description')} />
      {form.areas.length > 1 && <SelectField id="p_id_area" label={t('match_area')} {...bind('areaId')} choices={form.areas.map((area) => [area.id, area.name])} />}
      <NumberField id="p_area_order" label={t('order_display')} {...bind('position')} />
      <SelectField id="p_who_can_see" label={t('qui_peut_voir_ressource')} {...WIDE} {...bind('minimumLevelToSee')} choices={levels} />
      <hr />
      <Switch id="p_indisponible" label={t('declarer_ressource_indisponible')} className="custom-switch-on-warning" value={!values.isAvailable} onChange={(isUnavailable) => bind('isAvailable').onChange(!isUnavailable)} />
      <Switch id="p_acces_restreint" label={t('access')} help={t('who_can_book_explain')} {...bind('hasBookingList')} />
      <Switch id="p_confidentiel_resa" label={t('admin_edit_ressource_confidentiel')} {...bind('isConfidential')} />
      <div className="d-flex align-items-start">
        <Switch id="p_show_fic_room" label={t('montrer_fiche_presentation_ressource')} {...bind('hasSheet')} />
        {id && <PopupButton url={`/ressourcefiche?id_room=${id}`} icon="fa fa-search" title={t('admin_edit_ressource_voir_fiche')} className="btn btn-link p-0 ml-2" />}
      </div>
      <Switch id="p_show_comment" label={t('Afficher_description_complete_dans_titre_plannings')} {...bind('showsComment')} />
      <label htmlFor="p_comment_room">{t('description_complete')}</label>
      <HtmlEditor id="p_comment_room" label={t('description_complete')} {...bind('commentHtml')} />
    </Card>
  );
}

function BookingsCard({ room: { values, bind }, canEditAll }: { room: RoomValues; canEditAll: boolean }) {
  const { t } = useI18n();
  return (
    <Card title={t('admin_edit_ressource_reservations')} icon="calendar-check">
      <p className="mb-1">{t('type_affichage_reservation')}</p>
      <RadioChoices
        id="p_type_affichage_reser"
        {...bind('asksDuration')}
        choices={[
          [true, t('affichage_reservation_duree')],
          [false, t('affichage_reservation_date_heure')],
        ]}
      />
      <hr />
      <NumberField id="p_capacity" label={t('capacity')} {...WIDE} min={0} {...bind('capacity')} />
      {canEditAll ? (
        <NumberField id="p_max_booking" label={t('msg_max_booking')} {...WIDE} min={-1} note="(1)" {...bind('maxBookingsPerUser')} />
      ) : (
        <FixedValue label={t('msg_max_booking')} value={values.maxBookingsPerUser} columns={WIDE.columns} />
      )}
      <NumberField id="p_delais_max_resa_room" label={t('delais_max_resa_room')} {...WIDE} min={-1} note="(1)" tooltip={t('delais_max_resa_room_exemple')} {...bind('maxDaysAhead')} />
      <NumberField id="p_delais_min_resa_room" label={t('delais_min_resa_room')} {...WIDE} min={0} note="(1)" tooltip={t('delais_min_resa_room_exemple')} {...bind('minMinutesAhead')} />
      <NumberField id="p_delais_option_reservation" label={t('msg_option_de_reservation')} {...WIDE} min={0} {...bind('confirmationDays')} />
      <SelectField
        id="p_qui_peut_reserver_pour"
        label={t('qui_peut_reserver_pour_autre_utilisateur')}
        {...WIDE}
        {...bind('minimumLevelToBookForOthers')}
        choices={[
          [5, t('personne')],
          [4, t('les_administrateurs_restreints')],
          [3, t('les_gestionnaires_de_la_ressource')],
          [2, t('tous_les_utilisateurs')],
          // Équivaut à « personne » : seule une ancienne ressource l'a
          ...(values.minimumLevelToBookForOthers === 6 ? [[6, t('personne')] as const] : []),
        ]}
      />
      <hr />
      <Switch id="p_allow_action_in_past" label={t('allow_action_in_past')} help={t('allow_action_in_past_explain')} {...bind('allowsPast')} />
      <Switch id="p_dont_allow_modify" label={t('dont_allow_modify')} {...bind('locksBookings')} />
      <p className="text-muted small mb-0">
        <sup>(1)</sup> {t('delais_resa_room_exception')}
      </p>
    </Card>
  );
}

function FeaturesCard({ room: { bind } }: { room: RoomValues }) {
  const { t } = useI18n();
  const openers = useLevelChoices([0, 2, 3, 4, 5, 6], { zeroIsNobody: true });
  const participants = useLevelChoices(undefined, { zeroIsNobody: true });
  return (
    <Card title={t('configuration_ressource')} icon="cogs">
      <Switch id="p_moderate" label={t('msg_moderation_reservation')} {...bind('isModerated')} />
      <Switch id="p_active_ressource_empruntee" label={t('activer_fonctionalite_ressource_empruntee_restituee')} {...bind('tracksBorrowing')} />
      <Switch id="p_active_cle" label={t('activer_fonctionalite_gestion_cle')} {...bind('tracksKeys')} />
      <hr />
      <SelectField id="p_active_participant" label={t('activer_fonctionalite_participant')} {...WIDE} {...bind('participantLevel')} choices={openers} />
      <SelectField id="p_inscription_participant" label={t('admin_edit_ressource_inscription_participant')} {...WIDE} {...bind('minimumLevelToParticipate')} choices={participants} />
      <NumberField id="p_nb_participant_defaut" label={t('admin_edit_ressource_nb_participant_defaut')} {...WIDE} min={0} {...bind('defaultMaxParticipants')} />
    </Card>
  );
}

function ColorCard({ room: { values, bind } }: { room: RoomValues }) {
  const { t } = useI18n();
  return (
    <Card title={t('admin_edit_ressource_couleur')} icon="palette">
      <Switch id="p_couleur_active" label={t('admin_edit_ressource_couleur_active')} help={t('admin_edit_ressource_couleur_aide')} {...bind('hasOwnColor')} />
      {values.hasOwnColor && (
        <>
          <ColorField id="p_couleur_fond" label={t('admin_edit_ressource_couleur_fond')} {...WIDE} {...bind('backgroundColor')} />
          <ColorField id="p_couleur_texte" label={t('admin_edit_ressource_couleur_texte')} {...WIDE} {...bind('textColor')} />
          <ColorField id="p_couleur_icone" label={t('admin_edit_ressource_couleur_icone')} {...WIDE} {...bind('iconColor')} />
          <FormRow id="apercuCouleur" label={t('admin_edit_ressource_couleur_apercu')} {...WIDE}>
            <div id="apercuCouleur" className="form-control text-truncate" style={{ backgroundColor: values.backgroundColor, color: values.textColor }}>
              <i className="fas fa-key mr-1" style={{ color: values.iconColor }} />
              {values.name || t('admin_edit_ressource_couleur_apercu')}
            </div>
          </FormRow>
        </>
      )}
    </Card>
  );
}

function FixedValue({ label, value, columns }: { label: string; value: string | number; columns: [number, number] }) {
  return (
    <div className="form-group row">
      <span className={`col-sm-${columns[0]} col-form-label`}>{label}</span>
      <div className={`col-sm-${columns[1]}`}>
        <p className="form-control-plaintext">{value}</p>
      </div>
    </div>
  );
}
