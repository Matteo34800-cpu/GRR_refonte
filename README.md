# GRR : Gestion et Réservation de Ressources

GRR sert à réserver des salles, du matériel ou des véhicules : plannings au jour, à la semaine, au mois et à l'année, réservations périodiques, modération, statistiques et administration complète, en 12 langues.

Ce dépôt est une réécriture de [GRR](https://github.com/JeromeDevome/GRR) avec Symfony et React. Les fonctionnalités, l'interface et la base de données sont les mêmes ; une installation existante, à partir de GRR 3.2, se met à jour.

## Essayer

Avec Docker :

```
docker compose up
```

Puis ouvrir http://localhost:5173 et se connecter avec `ADMINISTRATEUR` / `Demo-1234`. La base contient des données de démonstration.

Swagger UI, pour lire et essayer l'API : http://localhost:5173/api/docs. L'API v1 s'active dans Système > Application interne. L'API interne, pour un administrateur connecté, est à http://localhost:5173/api/docs/internal.

## Mettre en ligne

Il faut PHP 8.3 ou plus récent et une base MySQL ou MariaDB. Les étapes sont dans [docs/mise-en-ligne.md](docs/mise-en-ligne.md).

## Organisation

| Dossier | Contenu |
| --- | --- |
| `backend` | API, en Symfony |
| `frontend` | Interface, en React |
| `personnalisation` | Données propres au site : connexion à la base, fichiers joints, images et styles |
| `docker` | Environnement de développement |
| `docs` | Documentation |

- [Documentation technique complète](docs/documentation.html) : base de données avec diagrammes UML, back et front (à ouvrir dans un navigateur)
- [Architecture et écarts avec l'ancienne version](docs/architecture.md)
- [Développer](docs/developpement.md)
- [Écrire un module](docs/modules.md)
- [API publique](docs/api.md)
- [Liste des fonctionnalités](docs/fonctionnalites.md)

## Licence

GRR est publié sous licence GNU GPL : [texte en anglais](LICENSE), [traduction en français](docs/licence_fr.html). GRR est développé par Jérôme Devome et ses contributeurs, et adapté de MRBS. Il est livré sans aucune garantie.
