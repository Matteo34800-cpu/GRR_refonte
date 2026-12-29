<?php

declare(strict_types=1);

namespace App\ExternalLogin\Ldap;

/** L'annuaire ne répond pas comme prévu. Le message est une clé de traduction. */
final class LdapFailure extends \RuntimeException
{
    public const WRONG_ACCOUNT = 'admin_config_ldap_erreur_identification';
}
