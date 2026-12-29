<?php

declare(strict_types=1);

namespace App\Booking\Notification;

/** Occasions d'envoyer un mail, avec les numéros des modèles de l'ancienne version (« mails_resa_1_2 »). */
enum NotificationKind: int
{
    case Created = 1;
    case Changed = 2;
    case Deleted = 3;
    /** Réservation « sous réserve » supprimée faute de confirmation. */
    case Expired = 4;
    case AwaitingModeration = 5;
    case Moderated = 6;
    /** La ressource n'a pas été rendue. */
    case Late = 7;

    /** Mail envoyé par le site, et non au nom de la personne qui a agi. */
    public function isFromSite(): bool
    {
        return \in_array($this, [self::Expired, self::AwaitingModeration, self::Late], true);
    }

    /** Le bénéficiaire qui agit lui-même sur sa réservation n'a pas besoin d'en être prévenu. */
    public function isKnownToActor(): bool
    {
        return \in_array($this, [self::Created, self::Changed, self::Deleted, self::Moderated], true);
    }
}
