<?php

declare(strict_types=1);

namespace App\ExternalLogin\SingleSignOn;

/** Service où la personne s'identifie, à la place du formulaire de GRR. */
enum SsoKind: string
{
    case Cas = 'cas';
    case LemonLdap = 'lemon';
    /** Le serveur web demande l'identifiant, ou un portail placé devant lui. */
    case Http = 'http';

    /** Clé de traduction du bouton de connexion. */
    public function label(): string
    {
        return match ($this) {
            self::Cas => 'authentification_CAS',
            self::LemonLdap => 'authentification_lemon',
            self::Http => 'authentification_http',
        };
    }
}
