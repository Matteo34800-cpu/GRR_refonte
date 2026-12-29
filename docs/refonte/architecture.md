# Refonte de GRR : architecture

But : la même application, les mêmes fonctionnalités et la même interface, avec un code propre et facile à étendre.

## Principes

- **L'ancien code reste en place comme référence** jusqu'à ce que toutes ses fonctionnalités soient portées. Il est retiré en dernier.
- **La base de données ne change pas de schéma** pendant la refonte. Les deux versions tournent sur la même base, ce qui permet de les comparer écran par écran.
- **L'interface garde le même HTML et les mêmes feuilles de style** (`css/`, thèmes compris).
- **Une fonctionnalité = une branche**, avec ses tests.

## Organisation

```
backend/    API JSON, Symfony 7.4 (LTS), PHP >= 8.3, Doctrine
  src/<Fonctionnalité>/      entités, règles métier et requêtes de la fonctionnalité
  src/<Fonctionnalité>/Api/  contrôleurs, sans règle métier
frontend/   React + TypeScript (Vite)
  src/features/<fonctionnalité>/   écrans, composants et appels d'API
  src/shared/                      ce qui sert à plusieurs fonctionnalités
```

Le découpage suit les fonctionnalités, pas les couches techniques : pour ajouter ou modifier une fonctionnalité, on travaille dans un dossier de chaque côté.

## Règles

- Le backend décide des droits et renvoie des données (« réservable », « réservée », « hors réservation »), jamais de HTML d'affichage.
- Le frontend affiche. Il ne recalcule aucun droit.
- Pas de variable globale ni d'accès direct à `$_GET` ou `$_SESSION`.
- Les niveaux d'accès, jusqu'ici des nombres de 0 à 6, sont une énumération (`AccessLevel`).
- Les textes viennent des catalogues existants (`translations/`), dans les 12 langues.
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
