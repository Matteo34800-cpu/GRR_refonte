# Écrire un module

Un module ajoute une fonctionnalité à GRR sans modifier son code. C'est une classe PHP, dans son propre dossier : `backend/modules/<Nom>/`. Elle est trouvée toute seule ; l'administrateur l'installe et l'active ensuite dans Administration > Système > Modules. Tant qu'elle n'est pas active, elle n'est jamais appelée.

La classe implémente `App\Module\Module` et, selon ses besoins, une ou plusieurs de ces interfaces :

| Interface | Ce que le module peut faire | Anciens points d'accroche |
| --- | --- | --- |
| `App\Module\ShowsContent` | Ajouter du contenu à un endroit de `App\Module\Place` | `hookLienConnexion1`, `2` et `3`, `hookEditRoom1`, `hookPlanning1` |
| `App\Module\ObservesBookings` | Réagir aux réservations créées, modifiées, acceptées, refusées ou supprimées | `hookReservation` |
| `App\Task\DailyTask` | Travailler une fois par jour | `hookTachesAuto` |
| `App\Module\AcceptsPasswords` | Reconnaître un identifiant et un mot de passe, avant l'annuaire et la boîte aux lettres | `hookAuthentification` |
| `App\Module\HasSettings` | Avoir une page de réglages, sans écrire de formulaire | `admin.php` du module |

Le constructeur reçoit tous les services de Symfony et de GRR dont le module a besoin. Un module en erreur est noté dans le journal et n'empêche jamais de réserver.

## Exemple

`backend/modules/Accueil/Accueil.php` :

```php
<?php

declare(strict_types=1);

namespace Modules\Accueil;

use App\Booking\Booking;
use App\Module\BookingChange;
use App\Module\HasSettings;
use App\Module\ModuleDescription;
use App\Module\ModuleField;
use App\Module\ModuleSettings;
use App\Module\ObservesBookings;
use App\Module\Place;
use App\Module\ShowsContent;
use App\User\User;
use Psr\Log\LoggerInterface;

final readonly class Accueil implements ShowsContent, ObservesBookings, HasSettings
{
    public function __construct(private ModuleSettings $settings, private LoggerInterface $logger)
    {
    }

    public function id(): string
    {
        return 'accueil';
    }

    public function description(): ModuleDescription
    {
        return new ModuleDescription('Accueil', 'Affiche un message au-dessus des plannings', '1.0', 'Mon établissement', 'GPL');
    }

    public function settings(): array
    {
        return ['message' => ModuleField::text('Message', default: 'Bonjour')];
    }

    public function contentAt(Place $place, ?User $user, ?int $roomId): string
    {
        // Le HTML est affiché tel quel : échapper ce qui vient d'une personne
        return Place::Planning === $place ? '<p>'.htmlspecialchars($this->settings->get($this, 'message')).'</p>' : '';
    }

    public function onBookingChange(Booking $booking, BookingChange $change): void
    {
        $this->logger->info("Réservation {$booking->id()} : {$change->name}");
    }
}
```

En production, vider le cache après avoir ajouté ou retiré un module : `php bin/console cache:clear`.

## Depuis un ancien module

Un ancien module est une suite de fichiers PHP qui utilisent les fonctions et les variables globales de l'ancienne version : il ne fonctionne pas tel quel. En reprenant son `id` dans la nouvelle classe, l'activation déjà enregistrée dans la base est gardée.
