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
- [x] Jour
- [x] Semaine (une ressource, toutes)
- [x] Mois (une ressource, toutes, vue compacte)
- [x] Année (une ressource, toutes)
- [x] Version imprimable
- [x] Glisser-déposer et étirement

## Réservations
- [x] Fiche d'une réservation
- [x] Suppression, seule ou avec sa série
- [x] Création, modification, copie
- [x] Périodicité
- [x] Champs additionnels
- [x] Modération
- [x] Échange de réservations
- [x] Participants
- [x] Pièces jointes
- [x] Emprunt, clés, courrier
- [x] Historique
- [x] PDF
- [x] Formulaire de demande de réservation

## Consultation
- [x] Recherche, rapports et statistiques
- [x] Fiche et droits d'une ressource ou d'un domaine
- [x] Pages de contenu et contact

## Compte
- [x] Mot de passe oublié
- [ ] Demande de création de compte
- [ ] Double authentification
- [ ] Mon compte, mes réservations, mes connexions

## Administration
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
- [x] Notifications par mail
