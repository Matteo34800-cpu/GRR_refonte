<?php

declare(strict_types=1);

namespace App\Upgrade;

/** Valeurs des anciennes versions et leur équivalent. */
final class LegacyData
{
    public const LANGUAGES = ['fr' => 'fr-fr', 'en' => 'en-gb', 'es' => 'es-es', 'it' => 'it-it', 'de' => 'de-de'];

    /** Couleurs des types de réservation, choisies dans une liste numérotée avant GRR 3.4. */
    public const TYPE_COLORS = [
        1 => '#F49AC2', '#99CCCC', '#FF9999', '#95a5a6', '#C0E0FF', '#FFCC99', '#e74c3c', '#3498db', '#DDFFDD', '#34495e',
        '#2ecc71', '#9b59b6', '#f1c40f', '#FF00DE', '#009900', '#e67e22', '#bdc3c7', '#C000FF', '#FF0000', '#FFFFFF',
        '#A0A000', '#f39c12', '#1abc9c', '#884DA7', '#4169E1', '#6A5ACD', '#AA5050', '#FFBB20',
    ];
    public const OTHER_TYPE_COLOR = '#CFCFCF';

    /** Modèles de mails renommés par GRR 4.6. */
    public const MAIL_TEMPLATES = [
        'mails_resacreation' => 'mails_resa_1_1', 'mails_resamodification' => 'mails_resa_2_1', 'mails_resasuppression' => 'mails_resa_3_1',
        'mails_resasuppression3' => 'mails_resa_4_1', 'mails_resamoderation' => 'mails_resa_5_1', 'mails_resamoderation2' => 'mails_resa_6_1',
        'mails_retardrestitution' => 'mails_resa_7_1', 'mails_resacreation2' => 'mails_resa_1_2', 'mails_resamodification2' => 'mails_resa_2_2',
        'mails_resasuppression2' => 'mails_resa_3_2', 'mails_resamoderation3' => 'mails_resa_5_2', 'mails_resamoderation4' => 'mails_resa_6_2',
        'mails_retardrestitution2' => 'mails_resa_7_2', 'mails_resamoderation5' => 'mails_resa_3_3', 'mails_resamoderation6' => 'mails_resa_5_3',
    ];

    /** Réglages écrits « y » ou « oui » avant GRR 5. */
    public const YES_NO_SETTINGS = [
        'ActiveModeDiagnostic', 'automatic_mail', 'cacher_lien_deconnecter', 'calcul_plus_mois', 'calcul_plus_mois2_all', 'calcul_plus_semaine_all',
        'ConvertLdapUtf8toIso', 'disable_login', 'envoyer_email_avec_formulaire', 'fct_crea_cpt', 'fct_drag_drop', 'fct_echange_resa', 'grr_mail_Bcc',
        'jours_cycles_actif', 'mail_contact_resa_captcha', 'mail_user_destinataire', 'mail_user_obligatoire', 'module_multisite', 'periodicite',
        'select_date_directe', 'show_courrier', 'show_holidays', 'sso_ac_corr_profil_statut', 'sso_IsNotAllowedModify', 'sso_redirection_accueil_grr', 'use_grr_url',
    ];
    public const YES = ['1', 'Y', 'YES', 'ON', 'OUI'];

    /** Réglages devenus différents selon le statut de la personne en GRR 4.3. */
    public const PER_STATUS_SETTINGS = ['display_beneficiaire', 'display_horaires', 'display_short_description', 'display_full_description', 'display_type'];
    public const STATUSES = ['nc', 'vi', 'us', 'gr', 'ad'];

    /** Une base mise à jour garde le comportement qu'elle avait, qui n'est pas toujours celui d'une installation neuve. */
    public const SETTINGS_KEEPING_BEHAVIOR = [
        'allow_users_modify_affichage' => '2', 'allow_users_modify_domaine' => '2', 'allow_users_modify_langue' => '2', 'allow_users_modify_theme' => '2',
        'backup_date' => '', 'calcul_plus_mois' => '1', 'calcul_plus_mois2_all' => '1', 'calcul_plus_semaine_all' => '1', 'cas_version' => 'CAS_VERSION_2_0',
        'fct_drag_drop' => '1', 'imprimante' => '0', 'mail_user_destinataire' => '1', 'max_resa_affiche' => '12', 'pass_nb_ch' => '0', 'pass_nb_maj' => '0',
        'pass_nb_min' => '0', 'pass_nb_sp' => '0', 'periodicite' => '1', 'select_date_directe' => '1',
    ];
}
