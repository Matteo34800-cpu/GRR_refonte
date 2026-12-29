# Organisation Scrum

Le Scrum commence avec le sprint 1. Ce qui a été fait avant (voir [l'inventaire](fonctionnalites.md)) l'a été sans ticket ni sprint : on ne crée pas de faux historique.

## Rôles

| Rôle | Qui | Fait quoi |
|---|---|---|
| Product Owner | Matteo | fixe les priorités, accepte ou refuse chaque ticket à la revue |
| Développement | Claude | estime, développe, teste, ouvre les pull requests |

## Déroulement

1. **Planification** : le Product Owner valide l'objectif et les tickets du sprint. Un sprint dure une semaine.
2. **Développement** : un ticket = une branche = une pull request vers `dev`.
3. **Revue** : démonstration sur `dev`, puis fusion de `dev` dans `master` si le Product Owner accepte.
4. **Rétrospective** : ce qu'on garde, ce qu'on change, noté en bas de ce fichier.

Un ticket avance ainsi : À faire → En cours → En revue → Terminé.

## Règles

- **Branche** : `feat/…`, `fix/…`, `docs/…` ou `chore/…`, créée depuis `dev`.
- **Commit** : `type(portée): description`, par exemple `feat(api): lister les réservations`.
- **Estimation** : en points (1, 2, 3, 5, 8). Ils comparent la taille des tickets, pas des heures. Au-delà de 8, on découpe.

### Prêt à démarrer

Le besoin est écrit, les critères d'acceptation sont vérifiables et le ticket est estimé.

### Terminé

- [ ] Les critères d'acceptation sont remplis
- [ ] Le comportement est le même que dans l'ancienne version, ou l'écart est noté dans `architecture.md`
- [ ] Des tests couvrent le ticket et toutes les vérifications automatiques passent
- [ ] La pull request est relue, puis fusionnée dans `dev`
- [ ] `fonctionnalites.md` est à jour

## Backlog

Priorités et estimations proposées, à valider par le Product Owner. Les identifiants seront remplacés par les numéros des tickets GitHub.

| N° | Ticket | Type | Priorité | Points | Sprint |
|---|---|---|---|---|---|
| GRR-1 | Message clair quand l'adresse de la fiche ressource est incomplète | Bug | Haute | 1 | 1 |
| GRR-2 | Comprendre et réduire la lenteur des pages | Bug | Haute | 3 | 1 |
| GRR-3 | API v1 : jetons | Fonctionnalité | Haute | 5 | 1 |
| GRR-4 | API v1 : consulter les sites, domaines, ressources et types | Fonctionnalité | Haute | 3 | 1 |
| GRR-5 | API v1 : consulter, créer et supprimer des réservations | Fonctionnalité | Haute | 5 | 2 |
| GRR-6 | Installation d'une base vide | Fonctionnalité | Haute | 5 | 2 |
| GRR-7 | Mise à jour d'une base existante | Fonctionnalité | Haute | 8 | 2 |
| GRR-8 | Application installable (PWA) | Fonctionnalité | Moyenne | 3 | 3 |
| GRR-9 | Recette complète face à l'ancienne version | Tâche | Haute | 8 | 3 |
| GRR-10 | Retirer le bouton de connexion de démo | Tâche | Haute | 1 | 3 |
| GRR-11 | Retirer l'ancien code | Tâche | Basse | 5 | 3 |

### GRR-1 : message clair quand l'adresse de la fiche ressource est incomplète

En tant qu'administrateur, je veux un message compréhensible quand une adresse est incomplète, pour savoir quoi faire.

- [ ] `/admin/admin.php?p=admin_edit_ressource` sans ressource affiche un message dans la page, avec le menu, et non « Unexpected Application Error! »
- [ ] Une erreur de l'API sur une autre page d'administration est affichée de la même façon

### GRR-2 : comprendre et réduire la lenteur des pages

En tant qu'utilisateur, je veux que les pages s'affichent vite. Mesuré sous Windows avec Docker, en développement : environ 1 s par appel à l'API, 3 à 6 s par page d'administration.

- [ ] Les temps sont mesurés en développement et en production, et la cause est identifiée
- [ ] En production, un appel simple à l'API (`/api/config`) répond en moins de 200 ms sur la même machine

### GRR-3 : API v1, jetons

En tant qu'application externe, je veux obtenir un jeton pour agir au nom d'un utilisateur.

- [ ] Créer un jeton, avec la vérification en deux étapes si elle est active : `POST /api/v1/auth/token` et `/auth/token/verify`
- [ ] Révoquer un jeton ou tous : `DELETE /api/v1/auth/token` et `/auth/tokens`
- [ ] `GET /api/v1/status` et `/me` répondent comme dans l'ancienne version
- [ ] Un jeton absent, expiré ou révoqué est refusé avec les mêmes codes que dans l'ancienne version

### GRR-4 : API v1, consulter les sites, domaines, ressources et types

En tant qu'application externe, je veux lire l'organisation des ressources.

- [ ] `GET /sites`, `/areas`, `/areas/{id}`, `/areas/{id}/rooms`, `/areas/{id}/types`, `/areas/{id}/extra-fields` et `/rooms/{id}` renvoient le même JSON que l'ancienne version
- [ ] Seules les ressources visibles par l'utilisateur du jeton apparaissent

### GRR-5 : API v1, consulter, créer et supprimer des réservations

En tant qu'application externe, je veux gérer les réservations d'un utilisateur.

- [ ] `GET /entries`, `/entries/{id}` et `/me/entries`, `POST /entries`, `DELETE /entries/{id}` respectent le format de l'ancienne version
- [ ] Les règles de réservation (droits, conflits, quotas, modération) sont celles des écrans

### GRR-6 : installation d'une base vide

En tant qu'administrateur, je veux installer GRR sans écrire de SQL.

- [ ] Une base vide est installée avec le schéma actuel, le premier administrateur et les réglages par défaut
- [ ] L'installation est refusée si la base contient déjà des tables GRR

### GRR-7 : mise à jour d'une base existante

En tant qu'administrateur, je veux passer à une nouvelle version sans perdre de données.

- [ ] Les mises à jour de l'ancienne version (`installation/fonctions/maj.php`) sont reprises, et les versions de départ acceptées sont indiquées
- [ ] Une base ancienne est mise à jour sans perte, ce qu'un test vérifie
- [ ] Relancer la mise à jour ne change rien

### GRR-8 : application installable (PWA)

En tant qu'utilisateur, je veux installer GRR sur mon téléphone ou mon ordinateur.

- [ ] Le navigateur propose l'installation, avec le nom et les icônes actuels
- [ ] Hors connexion, un message l'indique, comme dans l'ancienne version

### GRR-9 : recette complète face à l'ancienne version

En tant que Product Owner, je veux être sûr que rien ne manque avant de retirer l'ancien code.

- [ ] Chaque ligne de l'inventaire est comparée dans les deux versions, enregistrement des formulaires compris
- [ ] LDAP, SSO et IMAP sont essayés avec de vrais serveurs de test
- [ ] Chaque écart devient un ticket ou est noté dans `architecture.md`

### GRR-10 : retirer le bouton de connexion de démo

- [ ] `DemoLoginButton.tsx`, son utilisation et son test sont supprimés

### GRR-11 : retirer l'ancien code

Dépend de tous les autres tickets.

- [ ] L'ancien code est retiré, sans casser les fichiers que la nouvelle version utilise encore (styles, traductions, images)
- [ ] Le README décrit la nouvelle version

## Sprint 1

**Objectif : une application externe peut se connecter à GRR et lire les ressources, et les deux défauts connus sont réglés.**

Tickets : GRR-1, GRR-2, GRR-3, GRR-4 (12 points). Le sprint démarre quand le Product Owner le valide.

## Rétrospectives

Aucune pour l'instant.
