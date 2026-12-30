# Architecture

But : la même application, les mêmes fonctionnalités et la même interface, avec un code propre et facile à étendre.

## Principes

- **La base de données garde le schéma de l'ancienne version**, qu'une mise à jour reprend telle quelle.
- **L'interface garde le même HTML et les mêmes feuilles de style**, thèmes compris (`frontend/public/styles`).
- **Une fonctionnalité = une branche**, avec ses tests.

## Organisation

```
backend/    API JSON, Symfony 7.4 (LTS), PHP >= 8.3, Doctrine
  src/<Fonctionnalité>/      entités, règles métier et requêtes de la fonctionnalité
  src/<Fonctionnalité>/Api/  contrôleurs, sans règle métier
  modules/<Nom>/             modules ajoutés par le site
  translations/              textes, un fichier par langue
frontend/   React + TypeScript (Vite)
  src/features/<fonctionnalité>/   écrans, composants et appels d'API
  src/shared/                      ce qui sert à plusieurs fonctionnalités
  public/                          thèmes, images et bibliothèques servis tels quels
personnalisation/   données propres au site : connexion à la base, fichiers joints, images, styles
```

L'ancienne version, en PHP sans découpage, n'est plus dans ce dossier. Elle reste consultable dans l'historique Git et dans le dépôt d'origine.

Le découpage suit les fonctionnalités, pas les couches techniques : pour ajouter ou modifier une fonctionnalité, on travaille dans un dossier de chaque côté.

## Règles

- Le backend décide des droits et renvoie des données (« réservable », « réservée », « hors réservation »), jamais de HTML d'affichage.
- Le frontend affiche. Il ne recalcule aucun droit.
- Le code de chaque page est chargé quand on l'ouvre (`frontend/src/app/routes.tsx`). Un lien vers une autre partie du site est un `<Link>` ; `reloadDocument` recharge la page quand on passe entre la connexion, le site et l'administration, qui n'ont pas les mêmes feuilles de style.
- Un effet React ne sert qu'à suivre ce qui est hors de React : minuterie, défilement, éditeur de code. Le HTML venu de l'API passe toujours par le composant `Html`.
- Le statut du compte donne un rôle Symfony (`ROLE_VISITOR`, `ROLE_USER`, `ROLE_USER_MANAGER`, `ROLE_ADMIN`), et chaque rôle comprend les précédents (`role_hierarchy` dans `security.yaml`).
- Un contrôleur annonce qui peut l'utiliser avec `#[IsGranted]` : un rôle pour un droit général, ou la question d'un voter (`AdminPageVoter` pour les pages de l'administration, `PlaceVoter` pour les domaines et ressources, `BookingVoter` pour les réservations, `UserVoter` pour les comptes). Un argument `UserAccess` lui donne les droits de la personne connectée, un argument `Room`, `Area`, `Booking`… l'objet désigné par l'adresse.
- Les données reçues sont des classes en lecture seule, remplies et vérifiées par Symfony avant le contrôleur (`#[MapRequestPayload]`, `#[MapQueryString]`, `#[MapUploadedFile]`). Chaque règle est une contrainte dont le message est une clé de traduction.
- Pas de variable globale ni d'accès direct à `$_GET` ou `$_SESSION`.
- Les niveaux d'accès, jusqu'ici des nombres de 0 à 6, sont une énumération (`AccessLevel`).
- Les textes viennent des catalogues existants (`backend/translations`), dans les 12 langues.
- Les textes enregistrés échappés en HTML par l'ancienne version sont décodés à la lecture.

## Écarts volontaires avec l'ancienne version

| Écran | Ancienne version | Nouvelle version |
|---|---|---|
| Planning, info-bulle | une réservation confidentielle y montrait son bénéficiaire et sa description | ils sont masqués, comme dans la cellule |
| Planning du jour, accès à la fiche | le droit de la dernière ressource s'appliquait à toutes les colonnes | le droit est vérifié ressource par ressource |
| Connexion, compte inactif | le refus s'affichait même avec un mauvais mot de passe | il ne s'affiche qu'avec le bon, pour ne pas révéler les comptes existants |
| Journal des connexions | le navigateur était résumé, avec des erreurs sur les versions récentes | il est enregistré en entier |
| Planning, champs additionnels | l'info-bulle montrait à tous les champs confidentiels affichés dans les plannings | seuls les administrateurs du domaine les voient |
| Planning, réservation complète | elle perdait la couleur de son type | elle la garde |
| Planning, choix du site | proposé même quand le module multisite était désactivé | proposé seulement s'il est activé |
| Planning, titres | les apostrophes s'affichaient sous la forme « &#039; » | elles s'affichent normalement |
| Plannings semaine et mois, « + » | affiché selon trois réglages de calcul, parfois sur un jour déjà complet | affiché seulement quand une réservation est vraiment possible |
| Année, tous les domaines | restait vide sans le module multisite, et listait des domaines interdits | montre les domaines que la personne peut voir |
| Plannings, heures débordant sur un autre jour | notées différemment selon la vue | toujours « <== » et « ==> » |
| Plannings, type supprimé | la réservation disparaissait alors que le créneau restait pris | elle reste visible, sans couleur |
| Fiche, « effacer les réservations postérieures » | supprimait en réalité toute la série | supprime celles qui commencent après la réservation ouverte |
| Fiche, champs additionnels confidentiels | visibles de tous s'ils étaient affichés dans les plannings | réservés aux administrateurs, au bénéficiaire et au créateur |
| Titre et description mis en forme ([b], [url]…) | une adresse « javascript: » était acceptée | seules les adresses web sont des liens |
| Fiche, copie | proposée à tous ceux qui voient la ressource | proposée à ceux qui peuvent la réserver |
| Formulaire, réservation faite pour un autre | un simple utilisateur qui la modifiait la prenait à son nom | le bénéficiaire est gardé |
| Formulaire, personne extérieure | acceptée de tous par une requête directe | réservée à ceux qui peuvent réserver pour un autre |
| Formulaire, options de la ressource (clé, participants, modération…) | celles de la ressource de départ, même après en avoir changé | celles de la ressource choisie |
| Formulaire, modification | remettait à zéro la clé, le courrier et l'emprunt quand leur case n'était pas affichée | leur valeur est gardée |
| Formulaire, heure | saisie avec une horloge jQuery | champ d'heure du navigateur, au format de l'ordinateur |
| Formulaire, « définir par défaut » | oublié à la fermeture du navigateur | gardé |
| Formulaire, conflits | montraient le titre des réservations confidentielles ; page séparée pour les supprimer | titre masqué sans droit de lecture ; suppression proposée dans le formulaire |
| Limite de réservations, plusieurs ressources à la fois | chaque ressource comptait pour les suivantes, même dans la limite propre à chacune | seules les réservations de la ressource comptent dans sa limite |
| Réservation finissant à minuit | échappait au contrôle de l'heure de fermeture | contrôlée comme les autres |
| Durée en jours | décalée d'une heure au changement d'heure | garde la même heure |
| Périodicité, une semaine sur N | les semaines commençaient toujours le dimanche | elles commencent au premier jour de semaine du domaine |
| Périodicité mensuelle, un jour absent du mois (le 31, le 5e lundi) | débordait sur le mois suivant et décalait la suite | la date est passée ce mois-là ; pour un 5e jour de semaine, le dernier du mois est pris |
| Série, modification | repartait du premier jour de la série, même passé | repart de la première réservation que la personne peut encore modifier |
| Série, auteur | envoyé par le formulaire, donc falsifiable | repris de la série |
| Série, limite de réservations | à la modification, l'ancienne série comptait en plus de la nouvelle | seule la nouvelle compte |
| Modération, réservation déjà traitée | une seconde décision remplaçait la première, même depuis une page restée ouverte | la première décision est gardée |
| Modération, refus de toute la série | les réservations déjà acceptées perdaient leur série | elles la gardent |
| Modération, modification par un gestionnaire | il remplaçait la personne qui avait accepté et effaçait son motif | la décision est gardée |
| Participants, inscription d'autres personnes | acceptée de tous par une requête directe | réservée à ceux qui peuvent réserver pour un autre |
| Participants, « je m'inscris » | bouton proposé même quand l'inscription était ensuite refusée ; retour au planning | proposé seulement si elle est possible ; on reste sur la fiche |
| Emprunt avec rappel quotidien | la ressource n'apparaissait plus comme empruntée dans les plannings | elle y apparaît |
| Emprunt, rappel sans mail possible | l'option était choisie d'office | elle est grisée |
| Fiche, clé et courrier non suivis | enregistrer la fiche les remettait à zéro | leur valeur est gardée |
| Fichiers joints, téléchargement | adresse publique, ouverte à tous ceux qui la connaissent | le droit de voir les fichiers du domaine est vérifié |
| Fichiers joints, type | seul le nom était contrôlé | le contenu doit correspondre à l'extension |
| Fichiers joints, suppression | corbeille montrée à tous, sans confirmation ; retour au planning de la semaine | montrée à ceux qui peuvent supprimer, avec confirmation ; on reste sur la fiche |
| Fichiers joints, même nom | un nom déjà présent sur le serveur était refusé | accepté |
| Échange de réservations | Une réservation échangée vers une ressource modérée garde son état de modération | Elle est à valider, comme après une modification par un simple utilisateur |
| Glisser-déposer | Dans le calendrier du mois, seuls le numéro du jour et le lien « + » reçoivent la réservation | Toute la case du jour la reçoit |
| Échange par glisser-déposer | Un échange impossible est refusé par une alerte du navigateur | Le refus s'affiche dans la fenêtre de confirmation, qui montre aussi le type des réservations |
| Lettre de confirmation en PDF | Tous les textes de la lettre passent par des champs cachés que le navigateur renvoie, et peuvent être falsifiés | Seule l'adresse du bénéficiaire est saisie ; le reste est relu en base, et le droit d'ouvrir la fiche est vérifié |
| Lettre de confirmation, créneaux intitulés | Montre l'heure technique (12:00, 12:01…) | Montre le nom du créneau |
| Mails | envoyés pendant la requête, une alerte s'affiche si l'envoi échoue | envoyés juste après la réponse, l'échec est noté dans l'historique des mails |
| Mails | une série envoie le même mail pour chaque réservation touchée | un seul mail par série |
| Mails | le réglage « copie cachée » envoie en SMTP une copie visible (CC) | la copie est réellement cachée |
| Tâches du jour | script `verif_auto_grr.php`, appelé avec un mot de passe ou inclus dans la première page du jour | même adresse et même mot de passe, ou commande `php bin/console app:daily-tasks` ; sinon la première connexion de la journée |
| Demande de réservation | l'adresse du formulaire répond même quand l'administrateur l'a désactivé | l'accès est refusé si le formulaire est désactivé, ou réservé aux visiteurs connectés |
| Demande de réservation | minutes, durée ou adresse invalides ne sont contrôlées que par le navigateur | elles sont aussi contrôlées par le serveur |
| Formulaire de contact | le message part toujours au gestionnaire du site, même quand on écrit à un utilisateur ou au support | il part à la personne choisie, si les réglages autorisent à la contacter |
| Formulaire de contact | annonce « envoyé » même si l'envoi échoue | annonce l'échec |
| Annonce après la connexion | valider recharge la page | la fenêtre se ferme |
| Recherche : dates | Trois listes déroulantes par date | Un champ date |
| Recherche : date de fin proposée | Avant la date de début, si bien que la recherche ne trouve rien | Après la date de début, du nombre de jours réglé |
| Recherche : textes | Accents et apostrophes parfois introuvables, balises affichées telles quelles | Recherche et affichage du texte réel |
| Recherche : critère « site » | Jamais proposé | Proposé quand les sites sont activés |
| Tableaux : total | Trié et filtré avec les lignes | Toujours en bas |
| Tableaux : nombre de lignes | « Showing 1 to 10 of 10 entries » | « 1 - 10 / 10 » |
| Fiche d'une ressource | Ouverte à tous, même si son domaine est restreint | Réservée aux personnes qui ont accès au domaine |
| Fiche d'une ressource : textes visibles | Selon le plus haut niveau de droits, toutes ressources confondues | Selon le niveau de droits sur cette ressource |
| Photos d'une ressource | Dossier public, protégé par un nom difficile à deviner | Mêmes droits que la fiche |
| Plannings : textes mis en forme | Balises affichées telles quelles | Mise en forme affichée |
| Nouveau mot de passe | Conditions résumées en une ligne, longueur toujours annoncée à 8 | Conditions cochées au fil de la saisie, comme à la création de compte |
| Demande de compte : longueur du mot de passe | « 0 caractères minimum » affiché | Longueur réglée par l'administrateur |
| Demande de compte : mail aux gestionnaires | Aussi envoyé aux comptes inactifs | Seulement aux comptes actifs, avec réponse au demandeur |
| Mon compte : thème et langue | Impossible de revenir au choix de l'administrateur une fois un choix fait | « Choix de l'administrateur » s'enregistre |
| Mes réservations : filtre | Bouton « Afficher » après le choix | La liste change dès le choix |
| Mes réservations : couleurs | Les demandes à modérer restent vertes, à cause d'une mauvaise colonne | Orange, comme prévu |
| Mes réservations : description | Balises de mise en forme affichées telles quelles | Mise en forme appliquée |
| Mot de passe trop faible | Renvoi vers le changement de mot de passe, contournable selon les pages | Toute l'API est fermée tant qu'il n'est pas changé |
| Double authentification : méthodes ajoutées par des modules | Points d'accroche PHP | Code par mail seulement, un module ne peut pas en ajouter |
| Double authentification : secours | `$gc_double_auth_desactive` dans configperso.inc.php | `TWO_FACTOR_DISABLED=1` dans `.env.local` |
| Tableau de bord : alerte « dossier d'installation » | Affichée tant que `installation/` existe | Supprimée : ce dossier n'est plus accessible par le web |
| Tableau de bord : journal des mails | Annoncé « désactivé » alors que tous les envois sont notés | Message supprimé |
| Tableau de bord : réservations à modérer | Toujours vide pour un administrateur de domaine ou de site | Celles des ressources qu'il gère |
| Tableau de bord : nouvelles et version | Le site grr.devome.com est interrogé à chaque affichage et bloque la page | Réponse gardée une heure, chargée à part |
| Menu de l'administration | Pas de lien vers le tableau de bord pour un gestionnaire d'utilisateurs, qui y a pourtant accès | Lien affiché |
| Mode démonstration | Quelques actions seulement sont bridées | Rien ne peut être modifié dans l'administration ni dans les comptes |
| Multisite | N'importe quel administrateur de domaine peut activer ou désactiver le module | Réservé aux administrateurs généraux |
| Domaine, avec le module multisite | Un administrateur de domaine ne peut rien enregistrer : aucun site ne lui est proposé | Le site actuel est gardé |
| Domaine, durée maximale avec créneaux intitulés | Des jours convertis en minutes, puis encore multipliés à la vérification : la limite ne joue jamais | Enregistrée en jours |
| Domaine, nombre de créneaux intitulés | Toujours 10 à l'ouverture : enregistrer ajoute des créneaux vides | Le nombre réel |
| Changement du type de créneaux | Fenêtre d'alerte du navigateur | Avertissement dans la page |
| Suppression d'une ressource | Séries, participants, pièces jointes et ressource par défaut restent en base | Tout est supprimé |
| Ressource, retour d'un gestionnaire | Vers une page qui lui est refusée | Vers le planning du domaine |
| Éditeur de texte mis en forme | Summernote et jQuery | Réécrit, avec les mêmes boutons sauf l'aide |
| Textes mis en forme | Affichés tels quels, scripts compris | Mise en forme, images et vidéos gardées, scripts retirés |
| Type, changement de lettre | Les réservations gardent l'ancienne lettre et perdent leur type | Elles suivent la nouvelle lettre |
| Fusion de types | Le type retiré peut être celui des demandes de réservation | Refusée, comme la suppression |
| Types d'un domaine, type par défaut non valide | Remplacé par « aucun » avec un avertissement | L'enregistrement est refusé avec le même message |
| Suppression d'un champ additionnel | Ses valeurs restent dans les réservations | Elles sont effacées |
| Tableaux avec recherche et exports | Un habillage différent selon la page | Le même partout |
| Suppression d'un groupe | Ses membres gardent l'accès aux sites, domaines et ressources restreints reçu par lui | Tous les droits reçus par le groupe sont retirés |
| Droits, retrait de toute la liste | Enregistré sans aucun message | Le même message que les autres enregistrements |
| Accès restreints, groupes déjà choisis | Perdus à l'enregistrement suivant : leur identifiant manque dans la page | Gardés |
| Accès restreint à un domaine | N'importe quel administrateur de domaine peut modifier celui d'un autre domaine en changeant l'adresse | Refusé |
| Raccourcis vers les accès depuis la liste des domaines et des sites | Ouvrent la page sans choisir le domaine ou le site | Le domaine ou le site est choisi |
| Groupe, membre désactivé | Garde les droits du groupe | Ne les a plus tant que son compte est inactif |
| Listes doubles | Bootstrap Dual Listbox et jQuery | Réécrites, avec le même fonctionnement |
| Demandes de compte | la décision écrase la date de la demande ; le téléphone est perdu ; un même email peut servir deux fois | les deux dates sont gardées ; le téléphone passe dans le compte ; l'email doit être libre |
| Suppression d'un compte | laisse ses droits, ses groupes et ses appareils de confiance | les retire (ses réservations restent) |
| Compte rendu actif ou inactif en masse | les droits venus des groupes ne changent pas | ils sont recalculés |
| Suppression groupée de comptes | immédiate | demande confirmation |
| Enregistrement des réglages | Chaque réglage est écrit au fil de l'eau, une erreur laisse la page à moitié enregistrée | Tout est vérifié d'abord, puis tout est enregistré, ou rien |
| Début et fin des réservations | Un seul champ, les réservations hors période sont supprimées après une page de confirmation | Deux champs date, et une fenêtre indique combien de réservations seraient perdues avant d'enregistrer |
| Redirection HTTPS et affichage dans un cadre | Traités dans chaque page PHP | Appliqués par Symfony à toutes ses réponses |
| Réglages sans effet (imprimante, calcul des plages libres, adresse forcée, fenêtres d'alerte) | Présents, sans effet pour certains | Conservés à l'écran et en base, sans effet dans la nouvelle version |
| Couleurs du thème personnalisé | Écrites en base et recopiées dans un fichier CSS | Lues en base et servies par une adresse qui change à chaque modification |
| CSS personnalisé | Refuse aussi des sélecteurs valides, comme `[position=...]` | Refuse seulement ce qui peut exécuter du code ou charger une autre feuille |
| Fermeture d'une journée | Supprime les réservations entre 8 h et 19 h, et prévient par mail malgré l'avertissement qui dit le contraire | Supprime toutes celles de la journée, sans prévenir, comme annoncé |
| Calendriers de l'administration | Montrent des mois entiers, même hors de la période de réservation | Ne montrent que les jours ouverts aux réservations |
| Réservation en bloc | Une page rechargée à chaque étape | Une seule page, rien n'est envoyé avant la dernière étape ; tout est enregistré, ou rien |
| Suppression par dates | Laisse les fichiers joints sur le disque | Supprime aussi les fichiers joints |
| Serveur de mails | Le mot de passe vide ne dit pas s'il est gardé ; le mail d'essai annonce un succès même si l'envoi est désactivé | L'essai signale que l'envoi est désactivé ; `log_mail` et le nom de l'expéditeur restent sans effet, comme avant |
| Modèles de mails | Enregistre tous les modèles de toutes les langues | N'enregistre que ceux qui ont changé ; réinitialiser efface la modification |
| `$gc_MaxMail` | 30 envois au plus par page | Sans limite : les mails partent après la réponse |
| Journal des réservations | Heures dans le fuseau de la base de données, décalées si elle n'est pas réglée comme le site | Heures du site |
| Utilisateurs connectés | Une ligne par session | Une ligne par personne ; la déconnexion ferme toutes ses sessions |
| Nettoyage de la base | Les deux intitulés du tableau des tables étaient inversés | Remis dans le bon ordre |
| Nettoyage de la base | Effacer des réservations laissait leurs fichiers et leurs participants | Ils sont effacés avec elles |
| Restauration | Toutes les requêtes du fichier étaient exécutées | Seules celles qui recréent les tables de GRR le sont, les autres sont signalées |
| Sauvegarde | Adresse à appeler avec un mot de passe, ou ligne de commande | Commande `php bin/console app:backup <dossier>` en plus de l'ancienne adresse |
| Informations | Montrait `config.inc.php` | Montre les réglages du serveur équivalents, sans mot de passe ni clé |
| Import de réservations | Une réservation sur plusieurs jours finissait le premier jour, et une ligne refusée était comptée comme importée | La date de fin est respectée et l'échec est signalé |
| Import d'utilisateurs | Une colonne absente remettait le compte à zéro (actif, local) et un mot de passe vide était enregistré | Le compte garde ce que le fichier ne dit pas ; un compte local sans mot de passe est refusé |
| Import | Le lien apparaissait aux administrateurs de domaine, à qui la page était refusée | Le lien n'apparaît qu'aux administrateurs |
| Applications internes : chemin du dossier de GRR | À saisir pour lancer le script en ligne de commande | Supprimé : la commande `app:daily-tasks` n'en a pas besoin |
| Modules | Fichiers PHP procéduraux, avec un accès libre à tout GRR | Une classe par module, [voir comment en écrire un](modules.md). Les anciens modules sont à réécrire |
| Modules, import d'un ZIP | L'administrateur envoie du code PHP depuis le navigateur, aussitôt exécuté | Retiré : un compte volé donnait la main sur le serveur. Le dossier se copie sur le serveur |
| Modules, réglages | Page PHP écrite par le module | Champs décrits par le module, affichés par GRR |
| LemonLDAP et HTTP | L'identifiant pouvait venir de l'adresse (`?login=`), d'un cookie ou d'un en-tête que chacun peut écrire | Seule la variable posée par le serveur web compte (`REMOTE_USER`, ou celle de `SSO_LOGIN_VARIABLE`) |
| Accès à l'annuaire LDAP | Écrit, mot de passe compris, dans `config_ldap.inc.php` | Enregistré en base avec les autres réglages, mot de passe chiffré |
| Attributs CAS | Fonctions PHP à écrire dans `config_CAS.inc.php` | Noms des attributs saisis dans l'administration |
| Certificat du serveur CAS | Jamais vérifié | Vérifié, sauf si `CAS_CERTIFICATE_CHECKED=0` |
| IMAP et POP3 | Demandent l'extension PHP `imap`, retirée de PHP 8.4 | Fonctionnent sans extension |
| Correspondance des statuts | Un gestionnaire d'utilisateurs peut donner un statut supérieur au sien | Seuls les statuts que la personne a le droit de donner sont proposés |
| API v1 : mails | Envoyés avant la réponse, qui peut contenir `meta.warnings` | Envoyés après la réponse, sans avertissement. Les échecs sont dans le suivi des mails |
| API v1 : participants d'une ressource | Annoncés seulement quand le niveau demandé est 1 | Annoncés dès que la ressource en accepte |
| API v1 : date passée avant l'ouverture des réservations | `booking_in_past` | `closed_day` |
| API v1 : heure avec des secondes | Enregistrée telle quelle | Ramenée à la minute, comme dans les formulaires |
| API v1 : réservation après la fin de la période ouverte | Acceptée | Refusée (`closed_day`), comme dans les formulaires |
| API v1 : date en secondes hors limites | Erreur interne | Refusée (422) |
| Installation : base en panne | Si la base ne répond pas, n'importe quel visiteur peut relancer l'assistant et brancher GRR sur une autre base | L'assistant reste fermé dès qu'une base est configurée |
| Installation : mot de passe de la base | Recopié dans chaque page de l'assistant | Gardé par le navigateur le temps de l'assistant, jamais renvoyé par le serveur |
| GRR pas encore installé | Page qui propose l'installation ou la mise à jour | L'assistant s'ouvre directement |
| Configuration | `connect.inc.php` seulement | Variables d'environnement, sinon le même `connect.inc.php` |
| Serveur web | Dossier entier du dépôt, protégé par `.htaccess` ; peut être dans un sous-dossier du site | Seulement `backend/public`, à la racine d'un domaine ou d'un sous-domaine (`docs/mise-en-ligne.md`) |
| Mise à jour de la base : version de départ | Toutes, depuis GRR 1.3 | GRR 3.2 au plus tôt ; une base plus ancienne passe d'abord par GRR 4.6 |
| Mise à jour de la base : structure obtenue | Celle laissée par la suite des mises à jour, un peu différente d'une installation neuve | La même que celle d'une installation neuve, sans rien supprimer |
| Mise à jour de la base : options ajoutées depuis | Parfois coupées, selon la version de départ (glisser-déposer, périodicité…) | Actives, comme leur valeur par défaut le prévoit |
| Mise à jour de la base : lien « Forcer MaJ » | Rejoue la mise à jour sur une base à jour | Retiré : une mise à jour interrompue reprend d'elle-même |
