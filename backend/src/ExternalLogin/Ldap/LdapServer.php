<?php

declare(strict_types=1);

namespace App\ExternalLogin\Ldap;

/** Connexion à un annuaire. Seule classe à appeler l'extension « ldap » de PHP. */
class LdapServer
{
    private const TIMEOUT = 5;

    private \LDAP\Connection $connection;

    /** @throws LdapFailure */
    public function connect(LdapAccess $access): void
    {
        $hasPort = 1 === preg_match('#^ldaps?://[^/]*:\d+$#', $access->address);
        $connection = @ldap_connect($access->address.($hasPort ? '' : ':'.$access->port));
        if (false === $connection) {
            throw new LdapFailure('admin_config_ldap_erreur_connexion');
        }
        ldap_set_option($connection, \LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_set_option($connection, \LDAP_OPT_REFERRALS, 0);
        ldap_set_option($connection, \LDAP_OPT_NETWORK_TIMEOUT, self::TIMEOUT);
        ldap_set_option($connection, \LDAP_OPT_TIMELIMIT, self::TIMEOUT);
        if ($access->usesTls && !@ldap_start_tls($connection)) {
            throw new LdapFailure('admin_config_ldap_erreur_tls');
        }
        $this->connection = $connection;
        $isBound = '' === $access->login ? @ldap_bind($connection) : $this->accepts($access->login, $access->password);
        if (!$isBound) {
            // -1 : le serveur n'a pas répondu
            throw new LdapFailure(-1 === ldap_errno($connection) ? 'admin_config_ldap_erreur_connexion' : LdapFailure::WRONG_ACCOUNT);
        }
    }

    /** Un mot de passe vide serait accepté comme un accès anonyme : il est toujours refusé. */
    public function accepts(string $dn, #[\SensitiveParameter] string $password): bool
    {
        return '' !== $password && @ldap_bind($this->connection, $dn, $password);
    }

    /**
     * @param list<string> $attributes
     *
     * @return ?list<LdapEntry> nul si le chemin ou le filtre n'est pas valable
     */
    public function search(string $base, string $filter, array $attributes, int $limit = 0): ?array
    {
        $result = @ldap_search($this->connection, $base, $filter, $attributes, 0, $limit, self::TIMEOUT);

        return $result instanceof \LDAP\Result ? $this->entries($result) : null;
    }

    /** @return list<string> chemins que l'annuaire dit contenir */
    public function paths(): array
    {
        $result = @ldap_read($this->connection, '', '(objectClass=*)', ['namingContexts']);

        return $result instanceof \LDAP\Result ? ($this->entries($result)[0] ?? null)?->all('namingContexts') ?? [] : [];
    }

    /** @return list<LdapEntry> */
    private function entries(\LDAP\Result $result): array
    {
        $entries = [];
        for ($entry = @ldap_first_entry($this->connection, $result); false !== $entry; $entry = @ldap_next_entry($this->connection, $entry)) {
            $attributes = [];
            foreach (ldap_get_attributes($this->connection, $entry) as $name => $values) {
                if (\is_string($name) && \is_array($values)) {
                    unset($values['count']);
                    $attributes[strtolower($name)] = array_values(array_filter($values, \is_string(...)));
                }
            }
            $entries[] = new LdapEntry((string) ldap_get_dn($this->connection, $entry), $attributes);
        }

        return $entries;
    }
}
