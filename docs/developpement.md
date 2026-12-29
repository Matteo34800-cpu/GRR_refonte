# Développer

Seul Docker est nécessaire :

```
docker compose up    # http://localhost:5173
```

Swagger UI est à http://localhost:5173/api/docs pour l'API v1 et à http://localhost:5173/api/docs/internal pour l'API interne ([détails](api.md#essayer-les-appels)).

Le backend tourne sans le mode débogage de Symfony, qui relit tous les fichiers à chaque requête et rend l'application très lente quand le dossier est sur Windows. Une modification dans une classe est prise en compte tout de suite. Après avoir ajouté une classe, une adresse ou une configuration : `docker compose exec backend php bin/console cache:clear`. Pour travailler avec le débogage : `APP_DEBUG=1 docker compose up`.

Au premier démarrage, une base de démonstration est créée. Comptes : `ADMINISTRATEUR`, `ALICE` (utilisatrice) et `VISITEUR`, mot de passe `Demo-1234`. Pour repartir de zéro : `docker compose down -v`.

## Vérifications

```
docker compose exec backend vendor/bin/phpunit
docker compose exec -e APP_DEBUG=1 backend sh -c "php bin/console cache:clear && vendor/bin/phpstan"
docker compose exec backend vendor/bin/php-cs-fixer fix
docker compose exec frontend npm run lint
docker compose exec frontend npm test
```

Les tests du backend utilisent une base à part (`grr_test`), recréée avec le vrai schéma d'installation.

## Changer la structure de la base

La base d'une ancienne version se met à jour depuis le navigateur (`/installation/maj.php`) ou avec `php bin/console doctrine:migrations:migrate`. Les deux lancent les migrations Doctrine du dossier `backend/migrations`.

Pour une nouvelle table ou une nouvelle colonne :

1. la décrire dans `backend/config/installation/schema.sql`, qui sert aux installations neuves ;
2. augmenter `GrrWebsite::DATABASE_VERSION` ;
3. ajouter une migration qui ne fait rien (`skipIf`) quand la base est déjà à cette version, et qui écrit le nouveau numéro dans le réglage `version` à la fin.
