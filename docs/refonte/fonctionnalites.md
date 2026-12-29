# Inventaire des fonctionnalités

Liste tirée de `src/Devome/Grr/Routing/Pages.php` et de `admin/controleurs/`. Une case est cochée quand la fonctionnalité est portée et testée.

## Accès
- [x] Connexion par compte local, blocage après échecs, restrictions d'IP et d'horaires
- [x] Déconnexion et expiration de session
- [ ] Double authentification
- [ ] Changement de mot de passe obligatoire
- [ ] Réinitialisation du mot de passe
- [ ] Demande de création de compte
- [ ] LDAP, IMAP, SSO (CAS, LemonLDAP, HTTP)
- [x] Niveaux de droits par site, domaine et ressource

## Plannings
- [x] Jour (la fenêtre de détail, le glisser-déposer et l'échange arrivent avec les réservations)
- [x] Semaine (une ressource, toutes)
- [x] Mois (une ressource, toutes, vue compacte)
- [x] Année (une ressource, toutes)
- [x] Version imprimable
- [ ] Glisser-déposer et étirement

## Réservations
- [ ] Fiche d'une réservation
- [ ] Création, modification, suppression
- [ ] Périodicité
- [ ] Champs additionnels
- [ ] Modération
- [ ] Échange de réservations
- [ ] Participants
- [ ] Pièces jointes
- [ ] Emprunt, clés, courrier
- [ ] Historique
- [ ] PDF
- [ ] Formulaire de demande de réservation

## Consultation
- [ ] Recherche, rapports et statistiques
- [ ] Fiche et droits d'une ressource ou d'un domaine
- [ ] Pages de contenu et contact

## Compte
- [ ] Mon compte, mes réservations, mes connexions

## Administration
| Plannings semaine et mois, « + » | affiché selon trois réglages de calcul, parfois sur un jour déjà complet | affiché seulement quand une réservation est vraiment possible |
| Année, tous les domaines | restait vide sans le module multisite, et listait des domaines interdits | montre les domaines que la personne peut voir |
| Plannings, heures débordant sur un autre jour | notées différemment selon la vue | toujours « <== » et « ==> » |
| Plannings, type supprimé | la réservation disparaissait alors que le créneau restait pris | elle reste visible, sans couleur |
- [ ] Configuration générale, page de connexion, réservations, comptes, couleurs
- [ ] Sites, domaines, ressources, types, champs additionnels
- [ ] Utilisateurs, groupes, droits, demandes de compte
- [ ] Calendriers (hors réservation, fériés, vacances, jours cycle)
- [ ] Mails et modèles de mails
- [ ] Modules et points d'accroche
- [ ] Journaux, sauvegarde, import, nettoyage

## Technique
- [ ] API v1 par jetons
- [ ] Installation et mise à jour
- [ ] Application installable (PWA)
- [ ] Notifications par mail
