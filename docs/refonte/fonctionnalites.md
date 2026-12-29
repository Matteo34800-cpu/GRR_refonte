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
- [x] Fiche d'une réservation (les fichiers arrivent avec leur branche)
- [x] Suppression, seule ou avec sa série
- [x] Création, modification, copie
- [x] Périodicité
- [x] Champs additionnels
- [x] Modération (les mails arrivent avec les notifications)
- [ ] Échange de réservations
- [x] Participants
- [ ] Pièces jointes
- [x] Emprunt, clés, courrier (l'envoi immédiat d'un mail de retard arrive avec les notifications)
- [x] Historique
- [ ] PDF
- [ ] Formulaire de demande de réservation

## Consultation
- [ ] Recherche, rapports et statistiques
- [ ] Fiche et droits d'une ressource ou d'un domaine
- [ ] Pages de contenu et contact

## Compte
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
- [ ] Notifications par mail
