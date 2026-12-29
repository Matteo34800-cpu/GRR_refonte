# Lancer la nouvelle version

Seul Docker est nécessaire :

```
docker compose up                    # nouvelle version : http://localhost:5173
docker compose --profile legacy up   # et l'ancienne, sur la même base : http://localhost:8100
```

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
