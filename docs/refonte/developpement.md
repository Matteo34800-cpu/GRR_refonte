# Lancer la nouvelle version

Seul Docker est nécessaire :

```
docker compose up                    # nouvelle version : http://localhost:5173
docker compose --profile legacy up   # et l'ancienne, sur la même base : http://localhost:8100
```

Au premier démarrage, une base de démonstration est créée. Comptes : `ADMINISTRATEUR`, `ALICE` (utilisatrice) et `VISITEUR`, mot de passe `Demo-1234`. Pour repartir de zéro : `docker compose down -v`.

## Vérifications

```
docker compose exec backend vendor/bin/phpunit
docker compose exec backend vendor/bin/phpstan
docker compose exec backend vendor/bin/php-cs-fixer fix
docker compose exec frontend npm run lint
docker compose exec frontend npm test
```

Les tests du backend utilisent une base à part (`grr_test`), recréée avec le vrai schéma d'installation.
