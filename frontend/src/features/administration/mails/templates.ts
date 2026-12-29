/** Modèles de mails regroupés par onglet. Chaque modèle a la clé de traduction qui dit à qui il est envoyé. */
export const TEMPLATE_TABS: { id: string; title: string; templates: Record<string, string> }[] = [
  { id: 'entetepied', title: 'mail_type_entete_pied', templates: { entete: 'mail_desc_entete', pied: 'mail_desc_pied' } },
  { id: 'mailtest', title: 'mail_type_adm_test', templates: { test: 'mail_desc_admin_test' } },
  { id: 'resacreation', title: 'mail_type_resa_creation', templates: { resa_1_1: 'mail_desc_dest_adm', resa_1_2: 'mail_desc_dest_beneficiaire' } },
  { id: 'resamodification', title: 'mail_type_resa_modif', templates: { resa_2_1: 'mail_desc_dest_adm', resa_2_2: 'mail_desc_dest_beneficiaire', resa_2_3: 'mail_desc_dest_gestionnaire' } },
  { id: 'resasuppression', title: 'mail_type_resa_sup', templates: { resa_3_1: 'mail_desc_dest_adm', resa_3_2: 'mail_desc_dest_beneficiaire', resa_3_3: 'mail_desc_dest_gestionnaire' } },
  { id: 'resasuppressionauto', title: 'mail_type_resa_sup_auto', templates: { resa_4_1: 'mail_desc_dest_adm', resa_4_2: 'mail_desc_dest_beneficiaire' } },
  { id: 'resamoderation', title: 'mail_type_resa_moderation', templates: { resa_5_1: 'mail_desc_dest_adm', resa_5_2: 'mail_desc_dest_beneficiaire', resa_5_3: 'mail_desc_dest_gestionnaire' } },
  { id: 'resamoderationdecision', title: 'mail_type_resa_moderation_decision', templates: { resa_6_1: 'mail_desc_dest_adm', resa_6_2: 'mail_desc_dest_beneficiaire' } },
  { id: 'retardrestitution', title: 'mail_type_resa_retard', templates: { resa_7_1: 'mail_desc_dest_adm', resa_7_2: 'mail_desc_dest_beneficiaire', resa_7_3: 'mail_desc_dest_adm' } },
  { id: 'creationcompte', title: 'mails_creationcompte', templates: { creationcompte: 'mail_desc_compte_creation_admin' } },
  { id: 'demandecompte', title: 'mail_type_compte_demande', templates: { demandecompte: 'mail_desc_compte_creation', demandecompte2: 'mail_desc_compte_decision1', demandecompte3: 'mail_desc_compte_decision2' } },
  { id: 'demanderesa', title: 'mail_type_resa_demande', templates: { demanderesa: 'mail_desc_resa_demande_depot', demanderesa2: 'mail_desc_resa_demande_acceptee', demanderesa3: 'mail_desc_resa_demande_refusee' } },
  { id: 'reinitmdp', title: 'mail_type_reinit_mdp', templates: { reinitmdp: 'mail_desc_reinit_mdp' } },
  { id: 'doubleauth', title: 'double_auth_titre', templates: { doubleauth: 'mails_desc_double_auth' } },
];

/** L'en-tête et le pied n'ont pas de titre, et peuvent rester vides. */
export const isFrame = (name: string) => name === 'entete' || name === 'pied';

/** Comme sur le serveur : une image seule n'est pas un texte vide. */
export const isBlank = (html: string) => html.replace(/<(?!img)[^>]*>/gi, '').trim() === '';
