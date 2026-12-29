/** Informations d'une réservation que les plannings peuvent montrer. */
export const INFORMATION = [
  { id: 'beneficiaire', label: 'sum_by_creator' },
  { id: 'creator', label: 'created_by' },
  { id: 'horaires', label: 'horaires' },
  { id: 'short_description', label: 'namebooker' },
  { id: 'full_description', label: 'match_descr' },
  { id: 'type', label: 'type' },
  { id: 'participants', label: 'participants' },
] as const;

export const AUDIENCES = [
  { id: 'nc', label: 'statut_non_connecte', isSignedIn: false },
  { id: 'vi', label: 'statut_visitor', isSignedIn: false },
  { id: 'us', label: 'statut_user', isSignedIn: true },
  { id: 'gr', label: 'statut_user_gestionnaire', isSignedIn: true },
  { id: 'ad', label: 'statut_administrator', isSignedIn: true },
] as const;

export type InformationSetting = `display_${(typeof INFORMATION)[number]['id']}_${(typeof AUDIENCES)[number]['id']}`;

export const BOOKING_LABELS = {
  firstDay: 'title_begin_end_bookings',
  visu_fiche_description: 'visu_fiche_description_msg',
  acces_fiche_reservation: 'acces_fiche_reservation_msg',
  acces_config: 'acces_config_msg',
  allow_user_delete_after_begin: 'allow_user_delete_after_beginning_msg',
  UserAllRoomsMaxBooking: 'max_booking',
  select_date_directe: 'select_date_directe',
  periodicite: 'periodicite_msg',
  periodicite_hors_feries: 'periodicite_option_feries',
  periodicite_hors_vacances: 'periodicite_option_vacances',
  show_courrier: 'courrier_msg',
  fct_echange_resa: 'swapentry',
  fct_drag_drop: 'drag_drop',
  jours_cycles_actif: 'Activer_module_jours_cycles',
  mail_etat_destinataire: 'display_mail_etat_destinataire',
  mail_destinataire: 'display_mail_destinataire',
  mail_user_destinataire: 'mail_user_destinataire',
  mail_contact_resa_captcha: 'captcha_utiliser',
  demande_resa_type: 'admin_page_reservation_demande_type',
  introductionHtml: 'admin_page_reservation_texte_formulaire',
  area_list_format: 'explain_area_list_format',
  menu_gauche: 'display_menu_1',
  calcul_plus_semaine_all: 'admin_page_reservation_calcul_semaine_all',
  calcul_plus_mois: 'admin_page_reservation_calcul_mois',
  calcul_plus_mois2_all: 'admin_page_reservation_calcul_mois_all',
  legend: 'legend_msg',
  legend_icones: 'legend_icones_msg',
  imprimante: 'imprimante_msg',
  pdf: 'affichage_pdf',
  show_feries: 'admin_page_reservation_feries',
  show_holidays: 'holidays_msg',
  nb_calendar: 'affichage_calendriers_msg',
  max_resa_affiche: 'max_resa_affiche_explain',
  pview_new_windows: 'pview_new_windows_msg',
  display_level_view_entry: 'display_level_view_entry',
  javascript_info_disabled: 'javascript_info_disabled_msg',
  display_level_email: 'display_level_email_msg1',
  longueur_liste_ressources_max: 'longueur_liste_ressources',
  form_layout_centered: 'admin_page_reservation_layout',
};

type Toggle =
  | 'select_date_directe' | 'periodicite' | 'periodicite_hors_feries' | 'periodicite_hors_vacances' | 'show_courrier' | 'fct_echange_resa' | 'fct_drag_drop' | 'jours_cycles_actif'
  | 'mail_user_destinataire' | 'mail_contact_resa_captcha' | 'calcul_plus_semaine_all' | 'calcul_plus_mois' | 'calcul_plus_mois2_all' | 'legend' | 'legend_icones' | 'imprimante' | 'pdf'
  | 'show_feries' | 'show_holidays' | 'pview_new_windows' | 'display_level_view_entry' | 'javascript_info_disabled';

type Text = 'firstDay' | 'lastDay' | 'mail_destinataire' | 'introductionHtml' | 'area_list_format';

type Count =
  | 'visu_fiche_description' | 'acces_fiche_reservation' | 'acces_config' | 'allow_user_delete_after_begin' | 'allow_gestionnaire_modify_del' | 'UserAllRoomsMaxBooking' | 'mail_etat_destinataire'
  | 'demande_resa_type' | 'default_site' | 'default_area' | 'default_room' | 'menu_gauche' | 'nb_calendar' | 'max_resa_affiche' | 'display_level_email' | 'longueur_liste_ressources_max'
  | 'form_layout_centered';

export type BookingValues = Record<Toggle, boolean> & Record<Text, string> & Record<Count | InformationSetting, number>;
