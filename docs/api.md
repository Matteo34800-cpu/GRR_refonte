# API v1

Pour qu'une autre application (borne, application mobile, site de l'établissement) agisse dans GRR au nom d'une personne. L'administrateur l'active dans Système > Application interne.

L'API interne, `/api/…` sans `v1`, sert aux écrans de GRR et peut changer à tout moment : ne pas l'utiliser ailleurs.

## Essayer les appels

`/api/docs` ouvre Swagger UI : toutes les adresses de l'API v1, ce qu'elles reçoivent et renvoient, et un bouton pour les appeler. Demander un jeton avec `POST /api/v1/auth/token`, puis le coller dans **Authorize**. Les appels agissent sur les vraies données. La description seule, au format OpenAPI, est à `/api/docs.json`.

L'administrateur connecté à GRR a aussi l'API interne, à `/api/docs/internal`.

## Se connecter

```http
POST /api/v1/auth/token
Content-Type: application/json

{"login": "alice", "password": "…", "device_name": "Borne du hall"}
```

La réponse contient `data.token`, à envoyer ensuite dans chaque requête : `Authorization: Bearer grr_…`. Chez un hébergeur qui retire cet en-tête, utiliser `X-GRR-Token: grr_…`.

Un refus `two_factor_required` donne un `challenge`. L'envoyer avec le code reçu par mail à `POST /api/v1/auth/token/verify` : `{"challenge": "…", "code": "123456"}`.

Un jeton cesse de fonctionner à sa date d'expiration, quand la personne change de mot de passe, ou quand il est annulé. Les règles de connexion de GRR (adresses IP, horaires, site fermé) s'appliquent à chaque requête.

## Adresses

| Adresse | Effet |
|---|---|
| `GET /status` | L'API répond et est active (sans jeton) |
| `GET /me` | Personne connectée et fin du jeton |
| `DELETE /auth/token`, `DELETE /auth/tokens` | Annule ce jeton, ou tous ceux de la personne |
| `GET /sites`, `GET /areas?site_id=` | Sites et domaines visibles |
| `GET /areas/{id}`, et `/rooms`, `/types`, `/extra-fields` | Un domaine, ses ressources, ses types et ses champs additionnels |
| `GET /rooms/{id}` | Une ressource |
| `GET /entries?from=&to=&room_id=&area_id=` | Réservations, sept jours par défaut, un an au plus |
| `GET /me/entries?from=&to=` | Réservations de la personne, 90 jours par défaut |
| `GET /entries/{id}` | Une réservation |
| `POST /entries` | Réserver |
| `DELETE /entries/{id}?series=` | Supprimer : `0` seule, `1` toute la série, `2` elle et les suivantes |

Pour réserver : `room_id`, `start`, `end` et `name` sont obligatoires. `description`, `type` (sa lettre), `beneficiary` (un identifiant), `extra_fields` (`{"identifiant du champ": valeur}`) et `notify` sont facultatifs. Les dates suivent la norme ISO 8601. Sans fuseau, elles sont à l'heure de GRR.

Les domaines à créneaux nommés ne se réservent pas par l'API.

## Erreurs

```json
{"error": {"code": "slot_unavailable", "message": "Le créneau est déjà réservé.", "details": {"conflicts": []}}}
```

Le `code` ne change pas d'une version à l'autre, le `message` peut changer. La liste des codes est dans `App\PublicApi\Refusals`.

## Dans le code

La documentation est produite par NelmioApiDocBundle à partir des contrôleurs. Pour une nouvelle adresse de l'API v1 : un commentaire pour le titre, `#[Answer]` pour la réponse, et son schéma dans `backend/config/packages/nelmio_api_doc.yaml`. `PublicApiTest` échoue si une réponse ne correspond pas à son schéma.

L'API interne se documente seule : le groupe vient du dossier du contrôleur, le corps attendu de `#[MapRequestPayload]`. Les paramètres qu'un contrôleur lit directement dans la requête n'y sont pas, sauf à les ajouter avec les attributs `OpenApi\Attributes`.

Tout est dans `backend/src/PublicApi` : les contrôleurs dans `Api/`, la forme des réponses dans `View/`. Les réservations passent par les mêmes classes que le formulaire (`App\Booking\Editing\BookingEditor`), donc par les mêmes règles.
