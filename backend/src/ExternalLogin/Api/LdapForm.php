<?php

declare(strict_types=1);

namespace App\ExternalLogin\Api;

use App\ExternalLogin\Ldap\LdapAccess;
use Symfony\Component\Validator\Constraints as Assert;

/** Accès saisi par l'administrateur, dont le chemin n'est vérifié que pour l'enregistrer. */
final readonly class LdapForm
{
    public const WITH_PATH = 'with-path';

    public function __construct(
        #[Assert\NotBlank(message: 'admin_config_ldap_adresse_invalide')]
        #[Assert\Regex('#^ldaps?://[a-zA-Z0-9.\-:]+$#', message: 'admin_config_ldap_adresse_invalide')]
        public string $address,
        #[Assert\Range(min: 1, max: 65535, notInRangeMessage: 'invalid_parameters')]
        public int $port,
        public string $login = '',
        /** Null : celui déjà enregistré pour ce compte. */
        #[\SensitiveParameter]
        public ?string $password = null,
        public bool $usesTls = false,
        #[Assert\Regex('/^[a-zA-Z0-9]+=[^,]*(,\s*[a-zA-Z0-9]+=[^,]*)*$/', message: 'admin_config_ldap_chemin_invalide', groups: [self::WITH_PATH])]
        public string $base = '',
        public string $filter = '',
    ) {
    }

    #[Assert\IsTrue(message: 'admin_config_ldap_chemin_filtre_invalide', groups: [self::WITH_PATH])]
    public function hasBalancedFilter(): bool
    {
        return '' === $this->filter || (str_starts_with($this->filter, '(') && str_ends_with($this->filter, ')') && substr_count($this->filter, '(') === substr_count($this->filter, ')'));
    }

    public function access(?LdapAccess $known): LdapAccess
    {
        // Pour un autre serveur, il faut saisir de nouveau le mot de passe : il ne doit pas partir n'importe où
        $keeps = null !== $known && $known->login === $this->login && $known->address === $this->address && $known->port === $this->port;

        return new LdapAccess($this->address, $this->port, $this->login, $this->password ?? ($keeps ? $known->password : ''), $this->usesTls, $this->base, $this->filter);
    }
}
