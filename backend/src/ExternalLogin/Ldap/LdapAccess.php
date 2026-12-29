<?php

declare(strict_types=1);

namespace App\ExternalLogin\Ldap;

/** Comment joindre l'annuaire, et où y chercher. */
final readonly class LdapAccess
{
    public function __construct(
        /** « ldap://serveur » ou « ldaps://serveur ». */
        public string $address,
        public int $port,
        /** Vide pour un accès anonyme. */
        public string $login,
        #[\SensitiveParameter] public string $password,
        public bool $usesTls,
        public string $base = '',
        /** Condition ajoutée à toutes les recherches, entre parenthèses. */
        public string $filter = '',
    ) {
    }
}
